# Volunteer Event Registration System
**Aaliyah Powell | CS-230 | Full-Stack Web Application**

A full-stack web application for managing volunteer event sign-ups for a Breast Cancer 5K run, built with PHP, MySQL, JavaScript, and jQuery.

---

## Features
- **Live countdown timer** — counts down to the event start time, built with jQuery
- **Auto-hides link** — registration link and timer are removed when the event arrives
- **Real-time slot availability** — dropdown shows remaining spots per shift, updates after every registration
- **Duplicate prevention** — server-side check blocks repeat sign-ups for the same shift
- **Multiple shift support** — volunteers can sign up for more than one time slot
- **Smart dropdowns** — fully booked shifts are automatically disabled
- **Name validation** — server-side regex ensures names contain only letters and spaces
- **5 shift slots** managed across the system

## Database Design
- Normalized to **3rd Normal Form (3NF)**
- 3 tables: `VolunteerInformation`, `timeShifts`, `VolunteerSignup`
- Database and tables created programmatically on first load
- Foreign keys enforce referential integrity
- `UNIQUE KEY` constraints prevent duplicate registrations

## Tech Stack
| Layer | Technology |
|-------|-----------|
| Frontend | HTML, CSS, JavaScript, jQuery |
| Backend | PHP |
| Database | MySQL (3NF) |

## Files
- `Firstpage.html` — front page with countdown timer and link to registration
- `registrationPage.php` — volunteer registration form and all backend logic
- `csspagestyling.css` — styling for both pages
