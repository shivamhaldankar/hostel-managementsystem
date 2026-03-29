# Diagrams

## Diagram Theme

Use this Mermaid theme block for cleaner colors that match the application palette:

```mermaid
%%{init: {
  "theme": "base",
  "themeVariables": {
    "primaryColor": "#EAF0F6",
    "primaryTextColor": "#1F2D3D",
    "primaryBorderColor": "#2C3E50",
    "lineColor": "#7F8C8D",
    "secondaryColor": "#E8F6FD",
    "secondaryTextColor": "#1F2D3D",
    "secondaryBorderColor": "#3498DB",
    "tertiaryColor": "#F7FAFC",
    "tertiaryTextColor": "#1F2D3D",
    "tertiaryBorderColor": "#BFC9D3",
    "actorBkg": "#2C3E50",
    "actorTextColor": "#FFFFFF",
    "actorBorder": "#1F2D3D",
    "actorLineColor": "#7F8C8D",
    "signalColor": "#3498DB",
    "signalTextColor": "#1F2D3D",
    "labelBoxBkgColor": "#FFFFFF",
    "labelBoxBorderColor": "#BFC9D3",
    "activationBkgColor": "#D6EAF8",
    "activationBorderColor": "#3498DB",
    "noteBkgColor": "#FCF3CF",
    "noteBorderColor": "#F39C12"
  }
}}%%
flowchart LR
    A[Admin/Staff]
```

## High-level flow

```text
Browser
  |
  v
pages/*.php or actions/*.php
  |
  v
config/config.php
  |
  +--> Database.php
  +--> SessionManager.php
  `--> SecurityHelper.php
  |
  v
MySQL (hostel_management)
```

## Authentication flow

```text
student-login.php or login.php
  |
  v
actions/login_process.php
  |
  +--> lookup users by email
  |
  `--> fallback lookup students by email or registration_number
        |
        v
   password_verify(...)
        |
        v
   SessionManager::createSession()
        |
        v
   dashboard.php
```

## Main entity relationships

```text
users ----< audit_logs
users ----< complaints.requested_by
users ----< complaints.assigned_to
users ----< maintenance_requests
users ----< room_change_requests.reviewed_by

students ----< room_allocations >---- rooms
room_allocations ----< payments

students ----< complaints
rooms ----< complaints
students ----< room_change_requests
rooms ----< room_change_requests.current_room_id
```

## Current role behavior

```text
admin/staff
  -> management pages
  -> payment history
  -> complaint register
  -> room change request desk

student
  -> student-login.php
  -> dashboard.php (student view)
  -> profile.php
  -> my-room.php
  -> complaints.php
  -> payments.php (view only + proof upload)
  -> room-change-requests.php
```

## ER Diagram

```mermaid
erDiagram
    USERS {
        INT user_id PK
        VARCHAR email
        VARCHAR password_hash
        VARCHAR full_name
        ENUM role
        BOOLEAN is_active
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    STUDENTS {
        INT student_id PK
        VARCHAR registration_number
        VARCHAR first_name
        VARCHAR last_name
        VARCHAR email
        VARCHAR password_hash
        VARCHAR phone
        VARCHAR course
        VARCHAR academic_year
        DATE date_of_birth
        TEXT address
        VARCHAR guardian_name
        VARCHAR guardian_phone
        BOOLEAN is_active
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    ROOMS {
        INT room_id PK
        VARCHAR room_number
        INT floor_number
        ENUM room_type
        INT capacity
        INT current_occupancy
        DECIMAL rent_amount
        JSON amenities
        ENUM status
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    ROOM_ALLOCATIONS {
        INT allocation_id PK
        INT room_id FK
        INT student_id FK
        DATE allocation_date
        DATE expected_checkout_date
        DATE actual_checkout_date
        ENUM allocation_status
        DECIMAL monthly_rent
        TEXT notes
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    PAYMENTS {
        INT payment_id PK
        INT allocation_id FK
        DATE payment_date
        DECIMAL amount_paid
        VARCHAR payment_month
        ENUM payment_status
        VARCHAR payment_method
        VARCHAR receipt_number
        VARCHAR proof_image_path
        TEXT notes
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    COMPLAINTS {
        INT complaint_id PK
        INT student_id FK
        INT room_id FK
        VARCHAR title
        ENUM category
        TEXT description
        ENUM priority
        ENUM status
        INT requested_by FK
        INT requested_by_student_id FK
        ENUM requested_by_type
        INT assigned_to FK
        TEXT resolution_notes
        DATETIME resolved_at
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    ROOM_CHANGE_REQUESTS {
        INT request_id PK
        INT student_id FK
        INT current_room_id FK
        ENUM preferred_room_type
        TEXT reason
        ENUM status
        TEXT admin_notes
        INT reviewed_by FK
        DATETIME reviewed_at
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    MAINTENANCE_REQUESTS {
        INT maintenance_id PK
        INT room_id FK
        TEXT issue_description
        ENUM status
        ENUM priority
        INT requested_by FK
        INT assigned_to FK
        DATETIME completion_date
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    AUDIT_LOGS {
        INT log_id PK
        INT user_id FK
        VARCHAR action
        VARCHAR entity_type
        INT entity_id
        JSON old_values
        JSON new_values
        VARCHAR ip_address
        TIMESTAMP created_at
    }

    USERS ||--o{ AUDIT_LOGS : writes
    USERS ||--o{ COMPLAINTS : requests
    STUDENTS ||--o{ COMPLAINTS : submits
    USERS ||--o{ COMPLAINTS : assigned_to
    ROOMS ||--o{ COMPLAINTS : about

    STUDENTS ||--o{ ROOM_ALLOCATIONS : has
    ROOMS ||--o{ ROOM_ALLOCATIONS : assigned_in
    ROOM_ALLOCATIONS ||--o{ PAYMENTS : has

    STUDENTS ||--o{ ROOM_CHANGE_REQUESTS : creates
    ROOMS ||--o{ ROOM_CHANGE_REQUESTS : current_room
    USERS ||--o{ ROOM_CHANGE_REQUESTS : reviews

    ROOMS ||--o{ MAINTENANCE_REQUESTS : has
    USERS ||--o{ MAINTENANCE_REQUESTS : requests
    USERS ||--o{ MAINTENANCE_REQUESTS : assigned_to
```

## Use Case Diagram

```mermaid
flowchart LR
    A[Admin/Staff]
    S[Student]

    subgraph HMS[Hostel Management System]
        UC1((Login))
        UC2((Logout))
        UC3((View Dashboard))
        UC4((View Profile))

        UC5((Manage Students))
        UC6((Manage Rooms))
        UC7((Manage Allocations))

        UC8((View Payment History))
        UC9((Add Payment History))
        UC10((Update Payment Status))

        UC11((Manage Complaints))
        UC12((Review Room Change Requests))

        UC13((View My Room))
        UC14((View My Payments))
        UC15((Upload Payment Proof))
        UC16((Submit Complaint))
        UC17((View Complaint History))
        UC18((Submit Room Change Request))
        UC19((View Room Change History))
    end

    A --> UC1
    A --> UC2
    A --> UC3
    A --> UC4
    A --> UC5
    A --> UC6
    A --> UC7
    A --> UC8
    A --> UC9
    A --> UC10
    A --> UC11
    A --> UC12

    S --> UC1
    S --> UC2
    S --> UC3
    S --> UC4
    S --> UC13
    S --> UC14
    S --> UC15
    S --> UC16
    S --> UC17
    S --> UC18
    S --> UC19

    style HMS fill:#F7FAFC,stroke:#BFC9D3,stroke-width:2px,color:#1F2D3D
    style A fill:#2C3E50,stroke:#1F2D3D,stroke-width:2px,color:#FFFFFF
    style S fill:#3498DB,stroke:#21618C,stroke-width:2px,color:#FFFFFF

    class UC1,UC2,UC3,UC4 shared
    class UC5,UC6,UC7,UC8,UC9,UC10,UC11,UC12 admin
    class UC13,UC14,UC15,UC16,UC17,UC18,UC19 student

    classDef shared fill:#EBF5FB,stroke:#5DADE2,stroke-width:2px,color:#1F2D3D;
    classDef admin fill:#EAF0F6,stroke:#2C3E50,stroke-width:2px,color:#1F2D3D;
    classDef student fill:#E8F6FD,stroke:#3498DB,stroke-width:2px,color:#1F2D3D;
```

## Sequence Diagram

```mermaid
sequenceDiagram
    actor User
    participant Page as Browser/Page
    participant Action as PHP Action
    participant Config as config/config.php
    participant Session as SessionManager
    participant DB as MySQL

    User->>Page: Open login page
    Page->>Config: load config
    Config->>Session: start session/check auth
    Page-->>User: show login form

    User->>Action: Submit login
    Action->>Config: load config
    Action->>DB: find user/student
    DB-->>Action: account row
    Action->>Action: verify password
    Action->>Session: createSession()
    Action-->>User: redirect to dashboard

    User->>Page: Open dashboard
    Page->>Config: load config
    Config->>Session: validateSession()
    Page->>DB: load dashboard data
    DB-->>Page: stats/details
    Page-->>User: show dashboard

    alt Student views room details
        User->>Page: Open my-room.php
        Page->>Config: load config
        Config->>Session: validateSession()
        Page->>DB: fetch active allocation + room
        DB-->>Page: room details
        Page-->>User: show room details
    end

    alt Student submits complaint
        User->>Page: Open complaints.php
        Page->>Config: load config
        Config->>Session: validateSession()
        Page->>DB: fetch complaint history
        DB-->>Page: complaint list
        Page-->>User: show complaints

        User->>Action: Submit complaint form
        Action->>Config: load config
        Config->>Session: validateSession()
        Action->>DB: insert complaint
        DB-->>Action: success
        Action-->>User: redirect with success
    end

    alt Student uploads payment proof
        User->>Page: Open payments.php
        Page->>Config: load config
        Config->>Session: validateSession()
        Page->>DB: fetch payment history
        DB-->>Page: payment list
        Page-->>User: show payments

        User->>Action: Upload payment proof
        Action->>Config: load config
        Config->>Session: validateSession()
        Action->>Action: validate file
        Action->>DB: update payment proof path
        DB-->>Action: success
        Action-->>User: redirect with success
    end

    alt Student requests room change
        User->>Page: Open room-change-requests.php
        Page->>Config: load config
        Config->>Session: validateSession()
        Page->>DB: fetch current room + requests
        DB-->>Page: request history
        Page-->>User: show room change page

        User->>Action: Submit room change request
        Action->>Config: load config
        Config->>Session: validateSession()
        Action->>DB: insert request
        DB-->>Action: success
        Action-->>User: redirect with success
    end

    alt Admin/Staff manages payment history
        User->>Page: Open payments.php
        Page->>Config: load config
        Config->>Session: validateSession()
        Page->>DB: fetch payment history
        DB-->>Page: payment list
        Page-->>User: show payment history

        User->>Action: Add payment / update status
        Action->>Config: load config
        Config->>Session: validateSession()
        Action->>DB: insert or update payment
        DB-->>Action: success
        Action-->>User: redirect with success
    end

    alt Admin/Staff reviews room change
        User->>Page: Open room-change-requests.php
        Page->>Config: load config
        Config->>Session: validateSession()
        Page->>DB: fetch requests
        DB-->>Page: request register
        Page-->>User: show review screen

        User->>Action: Update room change request
        Action->>Config: load config
        Config->>Session: validateSession()
        Action->>DB: update request status
        DB-->>Action: success
        Action-->>User: redirect with success
    end
```

## Class Diagram

```mermaid
classDiagram
    class Database {
        -host
        -db_name
        -username
        -password
        -port
        -connection
        -error
        +getConnection()
        +execute(query, params, types)
        +query(query, params, types)
        +getRow(query, params, types)
        +getLastInsertId()
        +beginTransaction()
        +commit()
        +rollback()
        +getError()
        +disconnect()
    }

    class SessionManager {
        -db
        -session_timeout
        +createSession(user)
        +isAuthenticated()
        +validateSession()
        +verifyCsrfToken(token)
        +getCsrfToken()
        +getUserRole()
        +hasRole(role)
        +getUserId()
        +getUserEmail()
        +getUserFullName()
        +getAuthType()
        +destroySession()
        -getClientIP()
    }

    class SecurityHelper {
        +hashPassword(password)
        +verifyPassword(password, hash)
        +sanitizeString(input)
        +sanitizeEmail(email)
        +isValidEmail(email)
        +validatePasswordStrength(password)
        +isValidPhone(phone)
        +escapeString(connection, input)
        +sanitizeOutput(output)
        +generateToken(length)
        +verifyCsrfToken(token)
        +validateFileUpload(file, allowed_types, max_size)
        +logAudit(db, user_id, action, entity_type, entity_id, old_values, new_values)
    }

    class User {
        +user_id
        +email
        +password_hash
        +full_name
        +role
        +is_active
        +created_at
        +updated_at
    }

    class Student {
        +student_id
        +registration_number
        +first_name
        +last_name
        +email
        +password_hash
        +phone
        +course
        +academic_year
        +date_of_birth
        +address
        +guardian_name
        +guardian_phone
        +is_active
        +created_at
        +updated_at
    }

    class Room {
        +room_id
        +room_number
        +floor_number
        +room_type
        +capacity
        +current_occupancy
        +rent_amount
        +amenities
        +status
        +created_at
        +updated_at
    }

    class RoomAllocation {
        +allocation_id
        +room_id
        +student_id
        +allocation_date
        +expected_checkout_date
        +actual_checkout_date
        +allocation_status
        +monthly_rent
        +notes
        +created_at
        +updated_at
    }

    class Payment {
        +payment_id
        +allocation_id
        +payment_date
        +amount_paid
        +payment_month
        +payment_status
        +payment_method
        +receipt_number
        +proof_image_path
        +notes
        +created_at
        +updated_at
    }

    class Complaint {
        +complaint_id
        +student_id
        +room_id
        +title
        +category
        +description
        +priority
        +status
        +requested_by
        +requested_by_student_id
        +requested_by_type
        +assigned_to
        +resolution_notes
        +resolved_at
        +created_at
        +updated_at
    }

    class RoomChangeRequest {
        +request_id
        +student_id
        +current_room_id
        +preferred_room_type
        +reason
        +status
        +admin_notes
        +reviewed_by
        +reviewed_at
        +created_at
        +updated_at
    }

    class MaintenanceRequest {
        +maintenance_id
        +room_id
        +issue_description
        +status
        +priority
        +requested_by
        +assigned_to
        +completion_date
        +created_at
        +updated_at
    }

    class AuditLog {
        +log_id
        +user_id
        +action
        +entity_type
        +entity_id
        +old_values
        +new_values
        +ip_address
        +created_at
    }

    SessionManager --> Database
    SecurityHelper ..> Database

    Student "1" --> "many" RoomAllocation
    Room "1" --> "many" RoomAllocation
    RoomAllocation "1" --> "many" Payment

    Student "1" --> "many" Complaint
    Room "1" --> "many" Complaint
    User "1" --> "many" Complaint : assigned_to
    User "1" --> "many" Complaint : requested_by
    Student "1" --> "many" Complaint : requested_by_student

    Student "1" --> "many" RoomChangeRequest
    Room "1" --> "many" RoomChangeRequest
    User "1" --> "many" RoomChangeRequest : reviewed_by

    Room "1" --> "many" MaintenanceRequest
    User "1" --> "many" MaintenanceRequest : requested_by
    User "1" --> "many" MaintenanceRequest : assigned_to

    User "1" --> "many" AuditLog
```
