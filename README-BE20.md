# BE-20 — Laravel Middleware, Sessions, and CSRF

## Scope

This assignment extends the existing BE-19 Employee Management System. Existing department, designation, employee, project, filtering, relationship, and Form Request functionality is retained. The BE-20 changes add session-based sign-in, role-based route access, active-employee enforcement, flash messages, CSRF verification, and route throttling.

## Access rules

- `admin` accounts can access the existing employee-management routes: employees, departments, designations, projects, and employee-project assignments.
- `employee` accounts can access `/employee-portal` only when an Employee record with the same email exists and its `status` is `active`.
- Guests are redirected to `/login`.
- Employees cannot access administrator routes. Administrators cannot access the employee portal.
- An inactive or unlinked employee is logged out and redirected to the login page.

The `users.role` column is introduced by a separate migration. Existing users default to the least-privileged `user` role. Roles are assigned using a console command; there is no public role-selection or self-registration endpoint.

## Create portal accounts

Run these commands from the BE-20 project directory after migrations:

```cmd
C:\xampp\php\php.exe artisan app:create-portal-user admin@example.com admin
C:\xampp\php\php.exe artisan app:create-portal-user employee@example.com employee
```

The command securely prompts for a password. Employee accounts must match an existing active employee's email. Use an email that already exists in the `employees` table for an employee account.

## Run the application

```cmd
cd /d C:\xampp\htdocs\Bloomrix_PHP\Laravel\BE-20
C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8002
```

Open `http://127.0.0.1:8002/login`. If port 8002 is already in use, choose another free port.

## Middleware registration and route groups

Middleware aliases are registered in `bootstrap/app.php`:

- `employee.portal` — checks the authenticated user's employee role.
- `employee.active` — verifies the matching Employee record and active status.
- `admin.only` — restricts administration routes to administrators.

The middleware flow for the employee portal is authentication, employee-role access, active-account verification, then the controller. Administrative CRUD routes use authentication and the admin-only middleware. These are route middleware, not global middleware; the framework's standard `web` middleware group remains responsible for cookies, sessions, and request-forgery protection.

## Sessions, flash messages, and cookies

The application uses Laravel's file session driver for this local assignment. Authentication regenerates the session ID after successful sign-in. The employee portal stores and retrieves its last-access timestamp from the session. Logout invalidates the session (removing its stored data) and regenerates the CSRF token. Redirect status messages use flash session data and are displayed on the relevant pages. Laravel's standard encrypted session cookie configuration is retained.

## CSRF protection

All browser forms use Blade's `@csrf` directive. Laravel 13's `PreventRequestForgery` middleware remains enabled in the `web` middleware group. No CSRF exclusions are configured. Excluding a browser form route would remove an important cross-site request forgery defense and is not needed for this application.

`CsrfProtectionTest` verifies the rendered token field, confirms that the login POST route retains the framework middleware, and directly exercises the middleware with a POST request that has no valid token. Laravel intentionally skips token checks during ordinary feature tests, so the direct middleware test disables only that test-mode bypass; it does not change application middleware configuration.

## Throttling

The login POST route is limited to 5 requests per minute per client. The GET login route is limited to 10 requests per minute. Authenticated employee and administrator route groups are limited to 60 requests per minute.

## Middleware concepts covered

- **Request lifecycle:** global middleware runs around the request pipeline; route middleware runs before the selected route action and can stop the request or return a response.
- **Middleware request/response flow:** each middleware may inspect or reject a request before `$next($request)`, and may inspect or modify the response after it.
- **Custom middleware:** the three middleware classes in `app/Http/Middleware` enforce portal roles and employee status.
- **Registration:** aliases are registered through Laravel 13's `withMiddleware` configuration in `bootstrap/app.php`.
- **Route middleware and groups:** routes are grouped by employee-portal and administrator access requirements.
- **Global middleware:** Laravel's standard global and `web` middleware stacks are retained; access-control middleware is not made global because only selected routes require it.
- **Middleware parameters:** Laravel's `throttle:5,1` and `throttle:60,1` route middleware parameters set request limits and time windows.
- **Request filtering:** role and account-status checks prevent unauthorized requests from reaching controllers.
- **Response handling and modification:** rejected requests are redirected or receive HTTP 403 responses; accepted requests continue to their controllers. Middleware can also inspect the response returned by `$next($request)` and modify headers or response data afterward; the access-control middleware here does not add unrelated response changes.
- **Sessions:** sign-in regenerates the session ID; logout invalidates it; the portal stores temporary access context.
- **Flash data:** success and error messages survive the redirect and are removed after their flash lifetime.
- **Session drivers:** `file` is configured for the local assignment; Laravel also supports database, cookie, array, and other drivers.
- **Cookies:** Laravel's default encrypted session and XSRF cookie handling is retained.
- **CSRF:** forms carry a token and the default Laravel middleware verifies unsafe browser requests.
- **CSRF exclusions:** no route is excluded; exclusions would weaken request-forgery protection.
- **Request throttling:** the login and protected route groups use route-level limits.
- **Debugging:** use `route:list -v`, `route:list --path=employee-portal -v`, `route:list --path=employees -v`, and `storage/logs/laravel.log` to inspect route middleware and request failures.

## Verification

```cmd
C:\xampp\php\php.exe artisan optimize:clear
C:\xampp\php\php.exe artisan route:list -v
C:\xampp\php\php.exe artisan test
```

The feature tests cover guest denial, administrator authorization, employee authorization, inactive-account denial, flash messages, login throttling configuration, form CSRF tokens, and rejection of a tokenless POST by Laravel's request-forgery middleware.
