# Conference Organizer Web App

Simple multi-page PHP + PDO web interface for the conference database in `Conference.ddl`.

## Tech Stack

- PHP (server-rendered pages)
- PDO for database access
- Basic HTML/CSS (no external libraries)
- DDL works with any DBMS

## Project Files

- `conference.php` - Home page (main entry point) with navigation and conference image
- `committee.php` - Members by selected organizing sub-committee
- `rooms.php` - Students housed in a selected hotel room
- `schedule.php` - Conference schedule for a selected day
- `sponsors.php` - Sponsor listing, add sponsor, update sponsor tier, delete sponsor + associated sponsor attendees
- `jobs.php` - Jobs by selected company, add/delete job listing, and all available jobs
- `attendees.php` - Attendee lists, filter/search, add attendee, and edit attendee details
- `finance.php` - Intake totals (registration + sponsorship totals)
- `sessions.php` - Switch session day/time/location
- `db.php` - PDO connection and shared query/render helpers
- `config.php` - Database credentials
- `styles.css` - Basic styling
- `partials/header.php`, `partials/footer.php` - Shared layout

## Setup

1. Create and seed the database:
   - Run `Conference.ddl` in MySQL/MariaDB/PostgreSQL etc.
   - Docker example (MySQL 8):
     - Start a local MySQL container:
       - `docker run --name conference-db -e MYSQL_ROOT_PASSWORD=rootpass -e MYSQL_DATABASE=conference -e MYSQL_USER=conference_user -e MYSQL_PASSWORD=conference_pass -p 3306:3306 -d mysql:8`
     - Wait for MySQL to initialize, then import schema/data:
       - `docker exec -i conference-db mysql -uconference_user -pconference_pass conference < Conference.ddl`
     - If needed, verify tables were created:
       - `docker exec -it conference-db mysql -uconference_user -pconference_pass -e "USE conference; SHOW TABLES;"`
2. Configure DB credentials:
   - Preferred: set environment variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`.
   - Fallback: `config.php` includes local-development defaults if env vars are not set.
   - Example values for the Docker container above:
     - `DB_HOST=127.0.0.1`
     - `DB_PORT=3306`
     - `DB_NAME=conference`
     - `DB_USER=conference_user`
     - `DB_PASS=conference_pass`
3. Start a local PHP server from the project root:
   - `php -S localhost:8000`
4. Open:
   - [http://localhost:8000/conference.php](http://localhost:8000/conference.php)

## Functional Coverage

- display all members of a particular organizing sub-committee  (allow the user to choose the sub-committee from a drop down menu).
- for a particular hotel room, list all of the students housed in this room.
- display the conference schedule for a particular day.
- list the sponsors (company name) and their level of sponsorship
- for a particular company, list the jobs that they have available.
- list all jobs available.
- show the list of conference attendees as 3 lists: students, professionals, sponsors.
- add a new attendee.  If the attendee is a student, add them to a hotel room. 
- show the total intake of the conference broken down by total registration amounts and total sponsorship amounts.
- add a new sponsoring company
- delete a sponsoring company and it's associated attendees
- switch a session's day/time and/or location.