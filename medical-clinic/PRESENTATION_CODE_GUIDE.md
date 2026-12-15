# QMS Clinical — Code Guide for the Presentation

Everything behind the four code slides, so whoever presents can answer the teacher's follow-up questions.
For each code chunk: where it lives, the full code, what every part does, how it connects to the rest of
the app, which test proves it, and the questions a teacher is likely to ask (with answers).

> **Line numbers** match the code as of 15 Dec 2026, after the `aslan-dev` merge fixes. If you commit
> other changes first, re-check them with `grep -n "function book" app/Services/AppointmentService.php` etc.
> All paths are relative to the Laravel app folder `medical-clinic/`.

---

## 0. Project map (if asked "where is…?")

| What | Where |
|---|---|
| URLs → controller methods | `routes/web.php` |
| Controllers (HTTP layer) | `app/Http/Controllers/` (12 controllers) |
| Input validation classes | `app/Http/Requests/StoreAppointmentRequest.php` |
| Business rules | `app/Services/` (`AppointmentService`, `BillingService`, `BedAssignmentService`, `LabOrderService`) |
| Database tables (models) | `app/Models/` (21 Eloquent models) |
| Table definitions | `database/migrations/` (24 migrations) |
| Fake data for demos/tests | `database/factories/`, `database/seeders/DatabaseSeeder.php`, `AppointmentSeeder.php` |
| Pages (HTML) | `resources/views/` (18 Blade templates) |
| Automated tests | `tests/Feature/` (18 files, 93 tests) |
| Login / redirect settings | `bootstrap/app.php` |
| Timezone (Asia/Bishkek) | `config/app.php`, `config/database.php` (`DB_TIMEZONE +06:00`) |

**Stack:** PHP 8.5, Laravel 13, MySQL 8.4, Blade templates + Tailwind CSS, PHPUnit 12.

### How one request travels through the app (booking an appointment)

```
Browser form "Book Ticket"  (resources/views/appointments/index.blade.php)
  └─ POST /appointments                     routes/web.php:51  (inside Route::middleware('auth'))
       └─ AppointmentController@store       app/Http/Controllers/AppointmentController.php:213
            ├─ authorizeManagement()         …AppointmentController.php:203   → 403 unless admin/receptionist
            ├─ StoreAppointmentRequest       app/Http/Requests/StoreAppointmentRequest.php:23 → 422 if input invalid
            └─ AppointmentService::book()    app/Services/AppointmentService.php:29
                 ├─ lock doctor row, check overlap
                 ├─ nextQueueNumber()        app/Services/AppointmentService.php:297
                 └─ INSERT into appointments (MySQL checks unique indexes)
```

---

## 1. Slide "Booking that is safe when two people click at once"

**File:** `app/Services/AppointmentService.php` — method `book()`, **lines 29–85**
**Called from:** `AppointmentController::store()` (line 217) and `AppointmentSeeder`
**Route:** `POST /appointments` (`routes/web.php:51`, name `appointments.store`)

### Full code

```php
public function book(array $data, ?User $createdBy = null): Appointment
{
    return DB::transaction(function () use ($data, $createdBy) {
        // Lock the doctor's record to serialize concurrent bookings for this doctor
        $doctor = Doctor::where('id', $data['doctor_id'])->lockForUpdate()->firstOrFail();

        $start = Carbon::parse($data['scheduled_at']);
        $duration = (int) ($data['duration_minutes'] ?? 15);

        if ($duration <= 0) {
            throw ValidationException::withMessages([
                'duration_minutes' => 'Appointment duration must be at least 1 minute.',
            ]);
        }

        $end = (clone $start)->addMinutes($duration);

        // Check for overlapping active appointments for this doctor
        $overlap = Appointment::where('doctor_id', $doctor->id)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where(function ($query) use ($start, $end) {
                $query->whereRaw(
                    'scheduled_at < ? AND DATE_ADD(scheduled_at, INTERVAL duration_minutes MINUTE) > ?',
                    [$end->toDateTimeString(), $start->toDateTimeString()]
                );
            })
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'scheduled_at' => 'The selected doctor already has an active appointment during this time window.',
            ]);
        }

        $queueNumber = $this->nextQueueNumber($doctor->id, $start->toDateString());

        $appointment = new Appointment([
            'patient_id' => $data['patient_id'],
            'doctor_id' => $doctor->id,
            'type' => $data['type'] ?? 'consultation',
            'scheduled_at' => $start,
            'duration_minutes' => $duration,
            'status' => 'scheduled',
            'diagnosis' => $data['diagnosis'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        $appointment->queue_number = $queueNumber;
        if ($createdBy) {
            $appointment->creator()->associate($createdBy);
        }

        $appointment->save();

        return $appointment;
    });
}
```

The queue-number helper, **lines 297–306** of the same file:

```php
private function nextQueueNumber(int $doctorId, string $date, ?int $exceptAppointmentId = null): int
{
    $max = Appointment::withTrashed()
        ->where('doctor_id', $doctorId)
        ->whereDate('scheduled_at', $date)
        ->when($exceptAppointmentId, fn ($query) => $query->where('id', '!=', $exceptAppointmentId))
        ->max('queue_number');

    return (int) ($max ?? 0) + 1;
}
```

### What each part does

1. **`DB::transaction(...)`**: everything inside either fully succeeds or is fully undone. If anything throws, nothing is saved.
2. **`lockForUpdate()`**: Laravel turns this into `SELECT … FOR UPDATE`. MySQL locks that doctor's row until the transaction ends. A second request for the **same doctor** waits at this line until the first one commits. Bookings for **different doctors** don't wait for each other.
3. **Overlap check**: two time ranges overlap when *existing start < new end* AND *existing end > new start*. The existing end is calculated in SQL with `DATE_ADD(scheduled_at, INTERVAL duration_minutes MINUTE)`. Cancelled and no-show visits don't count. The `?` placeholders are **bound parameters**, so this raw SQL is still safe from SQL injection.
4. **`ValidationException`**: Laravel turns it into a 422 response with an error message under the field (the booking modal shows it in red).
5. **`nextQueueNumber()`**: the ticket number is the highest number this doctor has that day, plus 1. `withTrashed()` also counts soft-deleted appointments, because the database's unique index still counts them (see chunk 2).
6. **`queue_number` is set separately** (`$appointment->queue_number = …`), because it is deliberately **not** in the model's `$fillable` list. The server decides it, never the form.
7. **`creator()->associate($createdBy)`** records which staff member booked it (`created_by` column).

### Proved by these tests
- `tests/Feature/AppointmentControllerTest.php`: `test_can_book_new_appointment_via_post`, `test_booking_overlapping_slot_fails_with_validation_error`, `test_reschedule_to_another_doctor_takes_next_queue_number_for_that_doctor`
- `tests/Feature/CoreServicesTest.php`: `test_queue_number_skips_numbers_held_by_soft_deleted_appointments`

### Likely questions
- **"What happens without the lock?"** Two receptionists click Book at the same moment. Both run the overlap check before either has saved, both see "free", both insert, and you get a double booking with two identical ticket numbers. With the lock the second request waits, then sees the first booking and is refused.
- **"Why lock the doctor row and not the appointments table?"** Locking the whole table would block every booking in the clinic. Locking one doctor row only makes bookings for that doctor take turns.
- **"Why a service class instead of putting this in the controller?"** The same rule is used by the controller, the seeder and the tests. One place means one behaviour; the controller stays small (validate, authorise, call the service).
- **"Is `whereRaw` dangerous?"** Only if user input is pasted into the string. Here the values go in through `?` bindings.
- **"What if the doctor ID doesn't exist?"** `StoreAppointmentRequest` already checks `exists:doctors,id` (422), and `firstOrFail()` would give a 404 as a second line of defence.

---

## 2. Slide "MySQL itself refuses impossible data"

**Files:**
- `database/migrations/2026_11_13_153151_create_appointments_table.php`: **lines 18–29**
- `database/migrations/2026_11_13_153154_create_bed_assignments_table.php`: **lines 20–24**
- `database/migrations/2026_11_13_153204_add_database_check_constraints.php`: **line 16** (and lines 17–20)

### Full code

Appointments (`…create_appointments_table.php`, lines 17–29):
```php
$table->dateTime('scheduled_at');
$table->date('appointment_date')->storedAs('DATE(scheduled_at)');
$table->dateTime('active_slot')->nullable()
      ->storedAs("CASE WHEN status IN ('cancelled', 'no_show') OR deleted_at IS NOT NULL THEN NULL ELSE scheduled_at END");
$table->unsignedInteger('queue_number');
$table->enum('status', ['scheduled', 'waiting', 'in_progress', 'completed', 'cancelled', 'no_show'])->default('scheduled');
$table->text('diagnosis')->nullable();
$table->text('notes')->nullable();
$table->timestamps();
$table->softDeletes();

$table->unique(['doctor_id', 'active_slot'], 'unique_doctor_active_time');
$table->unique(['doctor_id', 'appointment_date', 'queue_number'], 'unique_doctor_daily_queue');
```

Bed assignments (`…create_bed_assignments_table.php`, lines 20–24):
```php
$table->unsignedBigInteger('active_bed_id')->nullable()->storedAs("CASE WHEN discharged_at IS NULL THEN bed_id ELSE NULL END");
$table->unique('active_bed_id', 'unique_active_bed');

$table->unsignedBigInteger('active_patient_id')->nullable()->storedAs("CASE WHEN discharged_at IS NULL THEN patient_id ELSE NULL END");
$table->unique('active_patient_id', 'unique_active_patient');
```

CHECK constraints (`…add_database_check_constraints.php`, lines 16–20):
```php
DB::statement("ALTER TABLE bed_assignments ADD CONSTRAINT chk_discharge_time CHECK (discharged_at >= admitted_at)");
DB::statement("ALTER TABLE bed_assignments ADD CONSTRAINT chk_bed_status_consistency CHECK (
    (status = 'admitted' AND discharged_at IS NULL) OR
    (status <> 'admitted' AND discharged_at IS NOT NULL)
)");
```
The same file also adds: fees and prices ≥ 0, discount ≤ invoice total, payment amount > 0, prescription quantity > 0, `day_of_week ≤ 6`, schedule start < end, and "a lab order is completed exactly when it has a completion time".

### What each part does
1. **`storedAs(...)`** creates a **stored generated column**: MySQL calculates its value from other columns on every insert and update. Our code never writes it (that's why these columns are not in the models' `$fillable`).
2. **The trick:** `active_slot` holds the appointment time only while the appointment is live. Once it is cancelled, a no-show or soft-deleted, it becomes `NULL`.
3. **A unique index allows any number of NULLs.** So `unique(['doctor_id', 'active_slot'])` means two *live* appointments can't share a doctor and start time, but any number of cancelled ones can.
4. **Beds:** `active_bed_id` is the bed's ID while the patient is still admitted, `NULL` after discharge. Its unique index means one current patient per bed; `active_patient_id` means one current bed per patient.
5. **`unique_doctor_daily_queue`**: no two appointments of one doctor on one day can share a ticket number.
6. **CHECK constraints** reject rows that break a rule (for example, a discharge time before the admission time).
7. **Foreign keys use `restrictOnDelete()`**: deleting a doctor or patient who has appointments is refused instead of silently deleting medical history.

### Likely questions
- **"Why enforce rules in the database if PHP already checks them?"** Defence in depth: PHP gives users friendly messages; MySQL is the last line that guarantees the data stays correct even if there's a bug, a second app, or someone running SQL by hand.
- **"What's the difference between a CHECK constraint and validation?"** Validation (`StoreAppointmentRequest`) checks what the user sent. A CHECK constraint is part of the table and applies to every write, from anywhere.
- **"Why `CASE WHEN` and not `IF()`?"** `CASE` is standard SQL. MySQL 8.0.16+ supports both generated columns and enforced CHECK constraints; we run MySQL 8.4.
- **"Why can't you use SQLite for tests then?"** These features are MySQL-specific, so tests run on a separate MySQL database `medical_clinic_testing` (see `phpunit.xml`).
- **"How do you undo a migration?"** Each migration has a `down()` method; `php artisan migrate:rollback` runs them in reverse order.

---

## 3. Slide "Permissions in one place, checked on every request"

**Files:**
- `app/Models/User.php`: role methods **lines 76–160**, `$fillable` **lines 16–26**
- `app/Http/Controllers/AppointmentController.php`: `authorizeManagement()` **lines 203–208**, `store()` **lines 213–229**
- `app/Http/Requests/StoreAppointmentRequest.php`: `rules()` **lines 23–33**
- `app/Http/Controllers/DashboardController.php`: `ensureAdmin()` **lines 18–21**
- `routes/web.php`: `/` route **lines 31–37**, all pages inside `Route::middleware('auth')` from **line 28**

### Full code

`app/Models/User.php`:
```php
// 'role' is deliberately NOT fillable: it must be set explicitly
protected $fillable = [
    'first_name', 'last_name', 'email', 'password', 'phone', 'date_of_birth', 'gender',
];

protected function casts(): array
{
    return [
        'password' => 'hashed',   // passwords are always stored as bcrypt hashes
        'date_of_birth' => 'date',
    ];
}

public function hasRole(string ...$roles): bool
{
    return in_array($this->role, $roles, true);
}

public function canManageAppointments(): bool      // line 101
{
    return $this->hasRole('admin', 'receptionist');
}

public function canManageOperations(): bool        // line 109
{
    return $this->hasRole('admin', 'doctor');
}

public function canAccessDashboardSection(): bool  // line 117
{
    return $this->hasRole('admin');
}

public function canAccessUsersSection(): bool      // line 125
{
    return $this->hasRole('admin');
}

public function canAccessAnalyticsSection(): bool  // line 133
{
    return $this->hasRole('admin', 'doctor');
}

public function canAccessAuditLogsSection(): bool  // line 141
{
    return $this->hasRole('admin');
}

public function homeRouteName(): string            // line 152: where each role lands after login
{
    return match (true) {
        $this->canAccessDashboardSection() => 'dashboard',
        $this->canManageAppointments() => 'appointments.index',
        $this->hasRole('doctor') => 'doctors.index',
        default => 'operations.index',
    };
}
```

`app/Http/Controllers/AppointmentController.php`:
```php
private function authorizeManagement(?Request $request = null): void   // line 203
{
    $user = $request?->user() ?? auth()->user();

    abort_unless($user?->canManageAppointments(), 403);
}

public function store(StoreAppointmentRequest $request): JsonResponse|RedirectResponse   // line 213
{
    $this->authorizeManagement($request);

    $appointment = $this->appointmentService->book($request->validated(), auth()->user());

    if ($request->wantsJson()) {
        return response()->json([
            'success' => true,
            'message' => 'Appointment booked successfully.',
            'appointment' => $appointment->load(['patient.user', 'doctor.user']),
        ], 201);
    }

    return redirect()->route('appointments.index')
        ->with('success', "Ticket #{$appointment->queue_number} booked successfully for {$appointment->patient->user->full_name}.");
}
```

`app/Http/Requests/StoreAppointmentRequest.php`:
```php
public function rules(): array
{
    return [
        'patient_id' => ['required', 'exists:patients,id'],
        'doctor_id' => ['required', 'exists:doctors,id'],
        'type' => ['required', 'in:consultation,operation,checkup,emergency'],
        'scheduled_at' => ['required', 'date'],
        'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:240'],
        'notes' => ['nullable', 'string', 'max:1000'],
    ];
}
```

`app/Http/Controllers/DashboardController.php` (called at the start of `index`, `export`, `broadcast`, `dismissBroadcast`):
```php
private function ensureAdmin(Request $request): void
{
    abort_unless($request->user()?->canAccessDashboardSection(), 403, 'Only administrators can access the Dashboard.');
}
```

`routes/web.php`:
```php
Route::middleware('auth')->group(function () {          // line 28: every page below needs a login
    Route::get('/', function (Request $request) {        // line 31
        if (! $request->user()?->canAccessDashboardSection()) {
            return redirect()->route($request->user()->homeRouteName());
        }

        return app(DashboardController::class)->index($request);
    })->name('dashboard');
    // …
});
```

### Who can do what

| Role | Lands on | Can open |
|---|---|---|
| admin | Dashboard | everything |
| receptionist | Queue board | Services, Appointments (manage), Operations (view) |
| doctor | Own workspace | Doctors, Services, Lobby, Operations (manage), Analytics; completes and cancels **own** appointments (section 6) |
| nurse, lab_technician, pharmacist, cashier | Operation schedule | Services, Lobby display, Operations (view) |

### Likely questions
- **"What stops a user from making themselves admin?"** `role` is not in `$fillable`, so `new User($request->validated())` ignores it. Registration sets the role explicitly and only from an allowed list (`RegisterController`, `REGISTRABLE_ROLES` excludes `admin`).
- **"Hiding the menu link isn't security, is it?"** Right, and that's why every controller checks again on the server. Typing `/dashboard` as a nurse returns **403 Forbidden**. The sidebar (`resources/views/layouts/app.blade.php`) uses the same `can…()` methods, so the menu and the server never disagree.
- **"Difference between 401/403/422?"** Not logged in → redirect to login (the `auth` middleware). Logged in but not allowed → 403. Allowed but input invalid → 422.
- **"Why not Laravel Policies/Gates?"** Honest answer: helper methods on `User` were simpler for a small team; moving them into Gates or Policies (`Gate::define('manage-appointments', …)`) is a natural next step and would let Blade use `@can`.
- **"How are passwords stored?"** The `'password' => 'hashed'` cast hashes them automatically with bcrypt; login uses `Auth::attempt()` (`LoginController`), and the session ID is regenerated after login to prevent session fixation.
- **"What about CSRF?"** Every form has `@csrf`, and every JavaScript `fetch` sends the `X-CSRF-TOKEN` header; Laravel rejects requests without it.

---

## 4. Slide "A doctor can't see two patients at once"

**Test file:** `tests/Feature/AppointmentControllerTest.php`: **lines 381–399**
**Code it tests:** `AppointmentService::startConsultation()`, `app/Services/AppointmentService.php` **lines 192–219**
**Endpoint:** `PATCH /appointments/{appointment}/start` (`routes/web.php:53`) → `AppointmentController::start()` (line 250)

### Full test

```php
public function test_cannot_call_in_patient_while_doctor_is_in_another_consultation(): void
{
    $doctor = Doctor::factory()->create();
    Appointment::factory()->for(Patient::factory())->for($doctor)->create([
        'scheduled_at' => now()->setTime(9, 0),
        'queue_number' => 1,
        'status' => 'in_progress',
    ]);
    $next = Appointment::factory()->for(Patient::factory())->for($doctor)->create([
        'scheduled_at' => now()->setTime(9, 30),
        'queue_number' => 2,
        'status' => 'waiting',
    ]);

    $response = $this->patchJson("/appointments/{$next->id}/start");

    $response->assertStatus(422)->assertJsonValidationErrors(['status']);
    $this->assertSame('waiting', $next->fresh()->status);
}
```
(The test class logs in as a receptionist in `setUp()`, lines 19–25, and uses `RefreshDatabase` so each test starts from an empty database.)

### The code it protects

```php
public function startConsultation(Appointment $appointment): Appointment
{
    if (! in_array($appointment->status, ['scheduled', 'waiting'], true)) {
        throw ValidationException::withMessages([
            'status' => "Cannot start consultation for an appointment in '{$appointment->status}' status.",
        ]);
    }

    return DB::transaction(function () use ($appointment) {
        // Serialize with other status changes for this doctor
        Doctor::where('id', $appointment->doctor_id)->lockForUpdate()->first();

        $doctorBusy = Appointment::where('doctor_id', $appointment->doctor_id)
            ->where('id', '!=', $appointment->id)
            ->where('status', 'in_progress')
            ->exists();

        if ($doctorBusy) {
            throw ValidationException::withMessages([
                'status' => 'This doctor is already in a consultation. Complete it before calling in the next patient.',
            ]);
        }

        $appointment->update(['status' => 'in_progress']);

        return $appointment;
    });
}
```

### What the test does (Arrange → Act → Assert)
1. **Arrange:** factories create a doctor, one appointment already `in_progress`, and a second one `waiting`. Factories live in `database/factories/` and fill in realistic fake data for every other column.
2. **Act:** `patchJson()` sends a real HTTP request through the whole app (routes → middleware → controller → service → MySQL).
3. **Assert:** the response must be 422 with an error on `status`, and the second appointment must still be `waiting` in the database (`fresh()` reloads it from the database).

### Running tests
```bash
php artisan test
```
```bash
php artisan test --filter=test_cannot_call_in_patient
```
93 tests, 586 assertions, about 15 seconds. They use the separate `medical_clinic_testing` database, never your real data.

### Likely questions
- **"Feature test vs unit test?"** A unit test checks one class in isolation; a feature test sends a request through the whole stack. Most of ours are feature tests because the risky parts are how the pieces fit together.
- **"What is `RefreshDatabase`?"** It migrates the test database once and wraps every test in a transaction that is rolled back afterwards, so tests don't affect each other.
- **"How do you know the tests aren't flaky?"** We ran the suite many times in a row; we found and fixed two flaky cases (random factory data colliding on bed numbers, and a random diagnosis).

---

## 5. Other questions the teacher may ask

- **How does the lobby TV update live?** Polling: JavaScript fetches `/appointments?feed=1` as JSON and redraws the queue, every 6 seconds on the queue board (`resources/views/appointments/index.blade.php:1555`) and every 5 seconds on the lobby screen (`resources/views/appointments/lobby.blade.php:344`). The controller returns JSON for that URL (`AppointmentController::index`), and for non-staff roles it leaves out private fields such as diagnosis and notes. WebSockets would be the next step.
- **What is Eloquent?** Laravel's ORM: each table has a model class (`app/Models/Appointment.php`), relations like `$appointment->patient->user` are methods (`belongsTo`, `hasMany`), and we eager-load them with `with([...])` to avoid the N+1 query problem.
- **What is a migration / seeder / factory?** A migration is version-controlled table structure; a factory generates fake rows; the seeder (`DatabaseSeeder`) builds the demo clinic: 5 departments, staff accounts, 9 doctors, 31 patients and today's sample appointments.
- **Soft deletes?** `deleted_at` is set instead of removing the row, so history is kept; normal queries hide those rows automatically.
- **Timezone?** The app and MySQL both use Asia/Bishkek (+06:00), set in `.env` (`APP_TIMEZONE`, `DB_TIMEZONE`).
- **How do I run the project?** `composer install`, copy `.env.example` to `.env`, set the MySQL credentials, `php artisan key:generate`, `php artisan migrate:fresh --seed`, `php artisan serve`, open http://localhost:8000 and log in as `admin@clinic.test` / `password` (demo data only).
- **What would you improve?** A real audit log table, encryption of medical fields, admin approval for staff sign-ups, screens for billing, beds and lab results (their services already exist and are tested), and checking bookings against `doctor_schedules`.

---

## 6. Doctors complete and cancel only their own visits

`AppointmentController::complete()` (line 266) and `cancel()` (line 293) call `authorizeClinicalAction()` (`app/Http/Controllers/AppointmentController.php`, **lines 333–349**). Booking, check-in, call-in and reschedule still use `authorizeManagement()` (admin and receptionist only).

```php
private function authorizeClinicalAction(Request $request, Appointment $appointment): void
{
    $user = $request->user();

    if ($user?->canManageAppointments()) {
        return;
    }

    $isOwnAppointment = $user?->hasRole('doctor')
        && $user->doctor !== null
        && $appointment->doctor_id === $user->doctor->id;

    abort_unless($isOwnAppointment, 403);
}
```

The doctor workspace (`resources/views/doctors/dashboard.blade.php`, around lines 593 and 631) sends its **Complete** and **Cancel** buttons to these endpoints.

**Tests:** `tests/Feature/AppointmentControllerTest.php`: `test_doctor_can_complete_and_cancel_their_own_appointments`, `test_doctor_cannot_complete_or_cancel_another_doctors_appointment`, `test_doctor_still_cannot_book_or_call_in_patients`.

- **"Why can't a doctor call in their own patient?"** By design, reception runs the queue (it controls the lobby TV and the chime); the doctor records the outcome. It's one line to change if the clinic wants doctors to call patients in.
- **"Why check the appointment's doctor, not just the role?"** Checking only the role would let any doctor change any other doctor's patients. This is the difference between *authentication* (who you are), *role-based authorisation* (what kind of user you are) and *ownership* (whether this record is yours).
