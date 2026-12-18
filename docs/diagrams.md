# Phase 2 Design Viewpoints

## 1. Use case diagram
```mermaid
flowchart LR
  Admin([Administrator]); Teacher([Teacher]); Student([Student])
  subgraph SIS[Student Information System]
    UC1((Log in / register / reset password))
    UC2((Manage students and teachers))
    UC3((Manage courses))
    UC4((Request / cancel registration))
    UC5((Approve or reject enrollment))
    UC6((Enter grades))
    UC7((Take attendance))
    UC8((View grades, GPA, attendance, transcript))
    UC9((Publish / read announcements))
    UC10((View reports and export CSV))
    UC11((Manage profile))
  end
  Admin --> UC1 & UC2 & UC3 & UC5 & UC6 & UC7 & UC9 & UC10 & UC11
  Teacher --> UC1 & UC6 & UC7 & UC9 & UC11
  Student --> UC1 & UC4 & UC8 & UC9 & UC11
```

## 2. Context diagram
```mermaid
flowchart LR
  A[Administrator] -->|records, decisions| SIS((SIS web application))
  T[Teacher] -->|marks, attendance, announcements| SIS
  S[Student] -->|registration requests| SIS
  SIS -->|reports, CSV| A
  SIS -->|class lists| T
  SIS -->|grades, GPA, transcript| S
  SIS <--> DB[(MySQL)]
```

## 3. Sequence: student registration request (FR-S5 to FR-S7)
```mermaid
sequenceDiagram
  actor Student
  participant App as app.php
  participant C as PortalController
  participant P as EnrollmentPolicy
  participant E as EnrollmentRepository
  participant DB as MySQL
  Student->>App: POST enroll (course_id, CSRF)
  App->>C: handlePost()
  C->>P: assertCanRequest(student, course)
  P->>DB: course, existing request, prerequisite, credits used, seats
  alt rule broken
    P-->>C: RuntimeException(message)
    C-->>Student: redirect with error flash
  else allowed
    C->>E: request(student, course)
    E->>DB: INSERT / re-open Pending
    C-->>Student: redirect with success flash
  end
```

## 4. Sequence: login
```mermaid
sequenceDiagram
  actor User
  participant L as login.php
  participant A as AuthController
  participant R as UserRepository
  User->>L: POST email, password, CSRF
  L->>A: login()
  A->>A: validate format
  A->>R: findByEmail()
  A->>A: password_verify()
  alt valid
    A-->>User: new session, redirect to app.php (role dashboard)
  else invalid
    A-->>User: "Incorrect email or password."
  end
```

## 5. Activity: enter grades (FR-T4, FR-T5)
```mermaid
flowchart TD
  S([Start]) --> C[Teacher selects a course]
  C --> M[Types midterm, coursework, final for every student]
  M --> V{Every mark present and within 20 / 30 / 50?}
  V -- No --> E[Show how many marks need fixing; save nothing] --> M
  V -- Yes --> T[Total = sum; letter from total]
  T --> W[(Save all grades in one transaction)]
  W --> F([Success message])
```

## 6. Class diagram
```mermaid
classDiagram
  class Database { -PDO connection  +connection() PDO }
  class Repository { <<abstract>> #PDO db  #rows() #row() #value() #run() }
  class UserRepository { +findByEmail() +emailTaken() +create() +profile() +createResetToken() }
  class PersonRepository { +search() +find() +create() +update() +delete() }
  class CourseRepository { +search() +catalogForStudent() +save() +summary() }
  class EnrollmentRepository { +creditsUsed() +request() +cancelPending() +decide() }
  class AcademicRepository { +roster() +saveMarks() +saveAttendance() +studentGrades() +academicSummary() }
  class AnnouncementRepository { +visibleTo() +save() +delete() }
  class NotificationRepository { +add() +forUser() +markAllRead() }
  class EnrollmentPolicy { +MAX_CREDITS = 18  +assertCanRequest() }
  class Grading { +total() +letter() +points() +gpa() +attendancePercent() }
  class Validator { +email() +password() +mark() +roleFromEmail() }
  class Auth { +login() +requireLogin() +requireRole() }
  class AuthController { +login() +register() +forgot() +reset() }
  class PortalController { +handlePost() +data(page) +export(type) +badges() }
  Repository <|-- UserRepository
  Repository <|-- PersonRepository
  Repository <|-- CourseRepository
  Repository <|-- EnrollmentRepository
  Repository <|-- AcademicRepository
  Repository <|-- AnnouncementRepository
  Repository <|-- NotificationRepository
  EnrollmentPolicy --> CourseRepository
  EnrollmentPolicy --> EnrollmentRepository
  PortalController --> EnrollmentPolicy
  PortalController --> Grading
  PortalController --> Validator
  PortalController --> Auth
  AuthController --> UserRepository
  Repository ..> Database : PDO
```

## 7. Entity relationship diagram
```mermaid
erDiagram
  users ||--o| students : profile
  users ||--o| teachers : profile
  departments ||--o{ students : has
  departments ||--o{ teachers : has
  departments ||--o{ courses : offers
  teachers ||--o{ courses : teaches
  courses ||--o{ courses : prerequisite
  students ||--o{ enrollments : requests
  courses ||--o{ enrollments : receives
  enrollments ||--o| grades : has
  enrollments ||--o{ attendance : has
  users ||--o{ announcements : writes
  courses ||--o{ announcements : targets
  users ||--o{ notifications : receives
  users ||--o{ password_resets : requests
```

## 8. Architecture
```mermaid
flowchart TB
  Browser --> Entry[app.php / login.php / register.php / forgot.php / reset.php]
  Entry --> Ctl[AuthController / PortalController]
  Ctl --> Svc[Services: Auth, Validator, Grading, EnrollmentPolicy]
  Ctl --> Repo[Repositories]
  Repo --> DB[(MySQL)]
  Ctl --> Views[views/layout, views/auth, views/pages]
```

## Project plan and task distribution
Fill in the real student names and dates in the SDD template (Phase_II_Project_template.docx). Suggested split: database and repositories; authentication and password reset; student portal; teacher portal; admin portal and reports; UI integration; tests and documentation.
