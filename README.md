# Time Travel API — Challenge Notes

This PR keeps the existing model/resource intact and adds the missing actions with tests. Scope is intentionally small and easy to review.

## What changed

- **Routing**

    - Fixed duplicate `/api` prefix in `routes/api.php` (Laravel adds it automatically).
    - Added `POST /api/{user}/forward` and `POST /api/{user}/back`.
    - Named routes: `api.travel`, `api.return`, `api.forward`, `api.back`.

- **Controller/Repository**

    - Centralized time arithmetic in `TimeTravelRepository` and delegated `back()` from the controller.
    - `forward/back` compute: `agent_now = traveled_to_date + (now - traveled_at_date)` then `± 1 week`.
    - Small guard prevents forward/back before any travel (clear error).

- **Request**

    - `TravelRequest::authorize()` returns `true` so authenticated API calls don’t 403.

- **Tests**
    - **Unit**: repository (`travel/return/forward/back`, guards, cumulative behavior), resource shape/math, and request validation rules.
    - **Feature/API**: travel/return/forward/back via `POST` endpoints; frozen time to avoid flakiness.
    - First Run NPM Run Build
    - composer test
    - or
    - php artisan test --testsuite=Unit
    - php artisan test --testsuite=Feature --filter=ApiTest

## Endpoints

All routes are under `/api` and require `auth:api` (Passport).

- `POST /api/{user}/travel`
    - Body:
        ```json
        { "location": "Paris", "travelTo": "1920-06-15 12:00:00" }
        ```
- `POST /api/{user}/return`
- `POST /api/{user}/forward`
- `POST /api/{user}/back`

### Response shape (example – TimeTravelResource)

```json
{
    "data": {
        "user": { "id": 1, "name": "Alice", "email": "alice@example.com" },
        "location": "Paris",
        "datetime": "1920-06-15 12:00:00",
        "traveledAt": "2024-01-01 00:00:00",
        "agentPerspectiveTimestamp": "1920-06-22 14:30:00"
    }
}
```

## Curl Examples

# Travel

curl -X POST "http://127.0.0.1:8000/api/$UID/travel" \
 -H "Authorization: Bearer $TOKEN" \
 -H "Content-Type: application/json" \
 -d '{"location":"Paris","travelTo":"1920-06-15 12:00:00"}'

# Forward one week (agent perspective)

curl -X POST "http://127.0.0.1:8000/api/$UID/forward" \
 -H "Authorization: Bearer $TOKEN"

# Back one week (agent perspective)

curl -X POST "http://127.0.0.1:8000/api/$UID/back" \
 -H "Authorization: Bearer $TOKEN"

# Return to present

curl -X POST "http://127.0.0.1:8000/api/$UID/return" \
 -H "Authorization: Bearer $TOKEN"

## If I had more time (V2 roadmap)

### Product/API

- Add GET /api/{user}/location?at=ISO8601 to query where the user was at a specific timestamp (uses the event log below).
- Consider a single POST /api/{user}/shift with { "days": ±7 } to generalize forward/back and enable other jumps.

### Data model & history

- Introduce an event-sourced table time_travel_events(user_id, event_type, from_location, to_location, departure_timestamp, arrival_timestamp, created_at) and a users.latest_travel_id FK for O(1) “current state” lookup.
- Backfill from existing users fields; provide a complete down migration.

### AuthZ & security

- Add Passport scopes (e.g., time:travel, time:shift, time:return) and enforce via middleware.
- Rate-limit the action endpoints to prevent accidental rapid shifts.

### Error contracts & DX

- Map domain exceptions to consistent JSON errors: e.g., map InvalidArgumentException to 422 with { "message": "Cannot move forward/back before traveling" }.
- Add idempotency keys (e.g., Idempotency-Key header) to avoid double-submits on action endpoints.

### Immutability & correctness nits

- Make agentPerspectiveTimestamp compute from a clone: $user->traveled_to_date->copy()->addSeconds(...) to avoid accidental Carbon mutation in the resource.
- Normalize all timestamps to a single timezone in responses (document the choice; server UTC is typical).

### Testing

## Add Feature tests for:

- 401/403 when missing token or acting on a different {user} (after strict authorize).
- 422 mapping when calling forward/back before any travel (after error handler).
- Contract tests for /location?at=... once the event log exists.
- Keep unit tests as they are (good coverage of time math), add one test around DST boundary just to be explicit.
