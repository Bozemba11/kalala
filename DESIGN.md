# System & Architectural Design Documentation
# Lost & Found System - ARU

## Table of Contents
1. [System Overview](#system-overview)
2. [Architecture Pattern](#architecture-pattern)
3. [System Architecture](#system-architecture)
4. [Database Design](#database-design)
5. [API Design](#api-design)
6. [Security Architecture](#security-architecture)
7. [User Roles & Permissions](#user-roles--permissions)
8. [Data Flow](#data-flow)
9. [Component Interactions](#component-interactions)
10. [File Structure](#file-structure)
11. [Design Patterns Used](#design-patterns-used)

---

## System Overview

### Purpose
A web-based Lost & Found management system for ARU (University) that allows users to report lost/found items, submit claims, and enables administrators to manage the entire process.

### Core Features
- Item reporting (lost/found)
- Claim submission and verification
- Admin dashboard for management
- CSV export functionality
- User authentication and authorization
- Role-based access control

### Technology Stack
- **Backend**: PHP (Vanilla)
- **Database**: MySQL/MariaDB
- **Frontend**: HTML, CSS, JavaScript
- **Dependency Management**: Composer
- **Web Server**: Apache (via XAMPP)

---

## Architecture Pattern

### Pattern: MVC (Model-View-Controller) - Simplified

The system follows a simplified MVC pattern adapted for vanilla PHP:

```
┌─────────────────────────────────────────────────────────────┐
│                     VIEW LAYER                               │
│  (pages/, admin/, auth/) - HTML templates with PHP          │
└─────────────────────────┬───────────────────────────────────┘
                          │
┌─────────────────────────▼───────────────────────────────────┐
│                   CONTROLLER LAYER                           │
│  (index.php, admin/*.php, auth/*.php) - Request handling    │
└─────────────────────────┬───────────────────────────────────┘
                          │
┌─────────────────────────▼───────────────────────────────────┐
│                    MODEL LAYER                               │
│  (includes/helpers.php, database/) - Data access logic      │
└─────────────────────────┬───────────────────────────────────┘
                          │
┌─────────────────────────▼───────────────────────────────────┐
│                   DATABASE LAYER                             │
│  (MySQL/MariaDB) - Persistent storage                       │
└─────────────────────────────────────────────────────────────┘
```

---

## System Architecture

### High-Level Architecture

```
┌──────────────────────────────────────────────────────────────┐
│                        CLIENT                                │
│              (Web Browser - User Interface)                  │
└────────────────────────────┬─────────────────────────────────┘
                             │ HTTPS
┌────────────────────────────▼─────────────────────────────────┐
│                    WEB SERVER (Apache)                       │
│                    .htaccess (Routing)                       │
└────────────────────────────┬─────────────────────────────────┘
                             │
┌────────────────────────────▼─────────────────────────────────┐
│                   APPLICATION LAYER                           │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │   Public     │  │   Auth       │  │    Admin     │      │
│  │   Pages      │  │   System     │  │   Dashboard  │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
└────────────────────────────┬─────────────────────────────────┘
                             │
┌────────────────────────────▼─────────────────────────────────┐
│                    SERVICE LAYER                             │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │  Auth        │  │  Validation  │  │  Export      │      │
│  │  Service     │  │  Helpers     │  │  Service     │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
└────────────────────────────┬─────────────────────────────────┘
                             │
┌────────────────────────────▼─────────────────────────────────┐
│                    DATA ACCESS LAYER                         │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │  Database    │  │  File        │  │  Session     │      │
│  │  Connection  │  │  Storage     │  │  Management  │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
└────────────────────────────┬─────────────────────────────────┘
                             │
┌────────────────────────────▼─────────────────────────────────┐
│                   DATA STORAGE                               │
│  ┌──────────────┐  ┌──────────────┐                         │
│  │  MySQL       │  │  Uploads/    │                         │
│  │  Database    │  │  Storage     │                         │
│  └──────────────┘  └──────────────┘                         │
└──────────────────────────────────────────────────────────────┘
```

### Layer Responsibilities

**Presentation Layer**
- Renders HTML templates
- Handles user input forms
- Displays data to users
- Located in: `pages/`, `admin/`, `auth/`

**Application Layer**
- Processes HTTP requests
- Implements business logic
- Coordinates between layers
- Located in: `index.php`, `admin/*.php`, `auth/*.php`

**Service Layer**
- Authentication and authorization
- Data validation and sanitization
- Export functionality
- Helper functions
- Located in: `includes/`, `auth/`, `security/`

**Data Access Layer**
- Database connection management
- Query execution
- File operations
- Session management
- Located in: `config/`, `database/`, `includes/`

---

## Database Design

### Entity Relationship Diagram (ERD)

```
┌─────────────┐       ┌─────────────┐       ┌─────────────┐
│    USERS    │       │    ITEMS    │       │   CATEGORIES │
├─────────────┤       ├─────────────┤       ├─────────────┤
│ id (PK)     │◄──────│ user_id (FK)│       │ id (PK)     │
│ email       │       │ id (PK)     │───────►│ category_id │
│ password    │       │ title       │       │ name        │
│ full_name   │       │ type        │       └─────────────┘
│ student_id  │       │ description │              ▲
│ role        │       │ status      │              │
│ created_at  │       │ date_       │              │
└─────────────┘       │ occurred    │              │
                      │ category_id │──────────────┘
                      │ location_id │
                      │ created_at  │
                      │ updated_at  │
                      └─────────────┘
                              │
                              │
                              ▼
                      ┌─────────────┐       ┌─────────────┐
                      │  LOCATIONS  │       │   CLAIMS    │
                      ├─────────────┤       ├─────────────┤
                      │ id (PK)     │       │ id (PK)     │
                      │ name        │       │ item_id (FK)│
                      └─────────────┘       │ claimant_id │
                                            │ status      │
                                            │ reference_  │
                                            │ code        │
                                            │ proof_      │
                                            │ description │
                                            │ admin_note  │
                                            │ created_at  │
                                            └─────────────┘
```

### Table Schemas

#### USERS Table
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    student_id VARCHAR(50),
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

#### ITEMS Table
```sql
CREATE TABLE items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('lost', 'found') NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    category_id INT NOT NULL,
    location_id INT NOT NULL,
    date_occurred DATE,
    status ENUM('open', 'resolved') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (location_id) REFERENCES locations(id)
);
```

#### CATEGORIES Table
```sql
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);
```

#### LOCATIONS Table
```sql
CREATE TABLE locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);
```

#### CLAIMS Table
```sql
CREATE TABLE claims (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    claimant_id INT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    reference_code VARCHAR(50) UNIQUE NOT NULL,
    proof_description TEXT,
    admin_note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id),
    FOREIGN KEY (claimant_id) REFERENCES users(id)
);
```

### Database Indexes
```sql
-- Performance indexes
CREATE INDEX idx_items_status ON items(status);
CREATE INDEX idx_items_type ON items(type);
CREATE INDEX idx_items_user ON items(user_id);
CREATE INDEX idx_claims_status ON claims(status);
CREATE INDEX idx_claims_item ON claims(item_id);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
```

---

## API Design

### RESTful Endpoints (Conceptual)

#### Authentication Endpoints
```
POST   /auth/login.php       - User login
POST   /auth/register.php    - User registration
POST   /auth/logout.php      - User logout
GET    /auth/forgot.php      - Password reset request
```

#### Public Endpoints
```
GET    /index.php            - Home page (item listing)
GET    /pages/item.php?id=X  - View single item
POST   /pages/report.php     - Submit new item
```

#### Admin Endpoints
```
GET    /admin/dashboard.php  - Admin dashboard
GET    /admin/items.php      - Manage items
POST   /admin/items.php      - Create/update item
GET    /admin/claims.php     - Manage claims
POST   /admin/claims.php     - Process claim
GET    /admin/export.php     - Export data (CSV)
```

### Request/Response Patterns

#### Authentication Flow
```php
// Request
POST /auth/login.php
{
    "email": "user@aru.ac.uk",
    "password": "secure_password"
}

// Response (Success)
Location: /index.php
Session: user_id, role, email

// Response (Failure)
Location: /auth/login.php?error=invalid_credentials
Flash Message: "Invalid email or password"
```

#### Item Reporting Flow
```php
// Request
POST /pages/report.php
{
    "type": "lost",
    "title": "Blue Backpack",
    "description": "Navy blue backpack with laptop compartment",
    "category_id": 1,
    "location_id": 3,
    "date_occurred": "2026-05-18"
}

// Response (Success)
Location: /index.php?success=item_reported
Flash Message: "Item reported successfully"
```

#### Claim Submission Flow
```php
// Request
POST /pages/claim.php
{
    "item_id": 123,
    "proof_description": "I can provide receipt and photos",
    "reference_code": "REF-2026-ABC123"
}

// Response (Success)
Location: /index.php?success=claim_submitted
Flash Message: "Claim submitted successfully"
```

---

## Security Architecture

### Security Layers

```
┌─────────────────────────────────────────────────────────────┐
│                    INPUT VALIDATION                          │
│  - sanitize() function for all inputs                       │
│  - Type checking and validation                              │
│  - Length restrictions                                      │
└────────────────────────────┬────────────────────────────────┘
                             │
┌────────────────────────────▼────────────────────────────────┐
│                   AUTHENTICATION                             │
│  - Password hashing (bcrypt)                                │
│  - Session management                                       │
│  - CSRF protection (conceptual)                              │
└────────────────────────────┬────────────────────────────────┘
                             │
┌────────────────────────────▼────────────────────────────────┐
│                  AUTHORIZATION                              │
│  - Role-based access control (RBAC)                          │
│  - require_role() function                                  │
│  - Page-level access checks                                  │
└────────────────────────────┬────────────────────────────────┘
                             │
┌────────────────────────────▼────────────────────────────────┐
│                   SQL INJECTION PREVENTION                   │
│  - Prepared statements (PDO)                                │
│  - Parameterized queries                                     │
└────────────────────────────┬────────────────────────────────┘
                             │
┌────────────────────────────▼────────────────────────────────┐
│                    OUTPUT ESCAPING                           │
│  - htmlspecialchars() for XSS prevention                     │
│  - Content Security Policy (via .htaccess)                  │
└─────────────────────────────────────────────────────────────┘
```

### Security Components

#### Input Sanitization
```php
// Location: includes/helpers.php
function sanitize($input) {
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return $input;
}
```

#### Password Hashing
```php
// Location: auth/register.php
$hashed_password = password_hash($password, PASSWORD_BCRYPT);
```

#### Role-Based Access Control
```php
// Location: includes/auth.php
function require_role($required_role) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $required_role) {
        header("Location: " . APP_URL . "/index.php");
        exit;
    }
}
```

#### SQL Injection Prevention
```php
// Location: All database queries
$stmt = $pdo->prepare("SELECT * FROM items WHERE id = :id");
$stmt->execute(['id' => $item_id]);
```

---

## User Roles & Permissions

### Role Matrix

| Permission | Admin | User |
|------------|-------|------|
| View all items | ✅ | ✅ |
| View own items | ✅ | ✅ |
| Create items | ✅ | ✅ |
| Edit own items | ✅ | ✅ |
| Edit any item | ✅ | ❌ |
| Delete items | ✅ | ❌ |
| View all claims | ✅ | ❌ |
| View own claims | ✅ | ✅ |
| Process claims | ✅ | ❌ |
| Export data | ✅ | ❌ |
| Manage users | ✅ | ❌ |
| Access admin dashboard | ✅ | ❌ |

### Role Definition
```php
// Role constants
const ROLE_ADMIN = 'admin';
const ROLE_USER = 'user';

// Permission checks
function can_edit_item($item, $user) {
    return $user['role'] === ROLE_ADMIN || $item['user_id'] === $user['id'];
}

function can_delete_item($user) {
    return $user['role'] === ROLE_ADMIN;
}

function can_process_claims($user) {
    return $user['role'] === ROLE_ADMIN;
}
```

---

## Data Flow

### Item Reporting Flow

```
┌──────────┐
│  User    │
└────┬─────┘
     │ 1. Navigate to report page
     ▼
┌──────────────┐
│ report.php   │
└────┬─────────┘
     │ 2. Fill form
     ▼
┌──────────────┐
│ Form Submit  │
└────┬─────────┘
     │ 3. POST to server
     ▼
┌──────────────┐
│ sanitize()   │ - Input validation
└────┬─────────┘
     │ 4. Validated data
     ▼
┌──────────────┐
│ db()->prepare│ - SQL preparation
└────┬─────────┘
     │ 5. Execute query
     ▼
┌──────────────┐
│ Database     │ - Insert record
└────┬─────────┘
     │ 6. Success
     ▼
┌──────────────┐
│ set_flash()  │ - Success message
└────┬─────────┘
     │ 7. Redirect
     ▼
┌──────────────┐
│ index.php    │ - Display updated list
└──────────────┘
```

### Claim Processing Flow (Admin)

```
┌──────────┐
│  Admin   │
└────┬─────┘
     │ 1. View claims dashboard
     ▼
┌──────────────┐
│ claims.php   │
└────┬─────────┘
     │ 2. Select claim
     ▼
┌──────────────┐
│ View details │
└────┬─────────┘
     │ 3. Approve/Reject
     ▼
┌──────────────┐
│ Form Submit  │
└────┬─────────┘
     │ 4. POST to server
     ▼
┌──────────────┐
│ require_role │ - Authorization check
└────┬─────────┘
     │ 5. Authorized
     ▼
┌──────────────┐
│ db()->prepare│ - Update claim status
└────┬─────────┘
     │ 6. Update item status
     ▼
┌──────────────┐
│ Database     │ - Transaction
└────┬─────────┘
     │ 7. Success
     ▼
┌──────────────┐
│ set_flash()  │ - Success message
└────┬─────────┘
     │ 8. Redirect
     ▼
┌──────────────┐
│ claims.php   │ - Updated list
└──────────────┘
```

---

## Component Interactions

### Component Dependency Graph

```
                    index.php
                       │
        ┌──────────────┼──────────────┐
        │              │              │
        ▼              ▼              ▼
   config/app.php  includes/     pages/
        │         helpers.php    item.php
        │              │              │
        ▼              ▼              ▼
   database/     includes/     includes/
   schema.php    auth.php      helpers.php
        │              │              │
        └──────────────┴──────────────┘
                       │
                       ▼
                  PDO (MySQL)
```

### Key Component Interactions

#### 1. Bootstrap Process (config/app.php)
```php
// Loads configuration
// Starts session
// Defines constants
// Initializes database connection
```

#### 2. Authentication Flow (includes/auth.php)
```php
// Checks session state
// Validates user permissions
// Redirects unauthorized users
// Provides require_role() function
```

#### 3. Helper Functions (includes/helpers.php)
```php
// sanitize() - Input sanitization
// db() - Database connection
// set_flash() - Flash messages
// redirect() - URL redirection
```

#### 4. Export Service (admin/export.php)
```php
// Validates export type
// Executes appropriate query
// Generates CSV output
// Sets headers for download
```

---

## File Structure

```
lost-found-aru/
├── admin/                      # Admin panel
│   ├── dashboard.php          # Admin dashboard
│   ├── items.php              # Item management
│   ├── claims.php             # Claim management
│   └── export.php             # CSV export
├── api/                       # API endpoints (future)
├── assets/                    # Static assets
│   ├── css/                   # Stylesheets
│   ├── js/                    # JavaScript
│   └── images/                # Images
├── auth/                      # Authentication
│   ├── login.php              # Login page
│   ├── register.php           # Registration page
│   ├── logout.php             # Logout handler
│   └── forgot.php             # Password reset
├── config/                    # Configuration
│   ├── app.php                # App configuration
│   └── database.php           # Database config
├── database/                  # Database
│   └── schema.sql             # Database schema
├── includes/                  # Shared includes
│   ├── auth.php               # Auth functions
│   ├── helpers.php            # Helper functions
│   └── header.php             # Common header
├── pages/                     # Public pages
│   ├── item.php               # Item details
│   ├── report.php             # Report item
│   └── claim.php              # Submit claim
├── security/                  # Security utilities
├── storage/                   # File storage
├── tests/                     # Test files
├── uploads/                   # User uploads
├── vendor/                    # Composer dependencies
├── .htaccess                  # Apache configuration
├── .gitignore                 # Git ignore rules
├── composer.json              # PHP dependencies
├── DESIGN.md                  # This file
├── index.php                  # Main entry point
└── README.md                  # Project documentation
```

---

## Design Patterns Used

### 1. Front Controller Pattern
- **Implementation**: `index.php` acts as the main entry point
- **Purpose**: Centralizes request handling and routing

### 2. Singleton Pattern
- **Implementation**: Database connection via `db()` function
- **Purpose**: Ensures single database connection instance

```php
function db() {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(...);
    }
    return $pdo;
}
```

### 3. Repository Pattern (Simplified)
- **Implementation**: Database queries in service layer
- **Purpose**: Abstracts data access logic

### 4. Helper Pattern
- **Implementation**: `includes/helpers.php`
- **Purpose**: Reusable utility functions

### 5. Middleware Pattern (Conceptual)
- **Implementation**: `require_role()` and authentication checks
- **Purpose**: Request filtering and authorization

### 6. Flash Message Pattern
- **Implementation**: `set_flash()` function
- **Purpose**: Temporary message storage between requests

---

## Future Enhancements

### Scalability Considerations
- Implement caching layer (Redis)
- Add database connection pooling
- Implement API rate limiting
- Add CDN for static assets

### Security Enhancements
- Implement CSRF tokens
- Add 2FA for admin accounts
- Implement audit logging
- Add API key authentication

### Feature Additions
- Email notifications
- Image upload for items
- Geolocation for items
- Mobile app API
- Advanced search and filtering
- Analytics dashboard

---

## Design Principles Applied

1. **Separation of Concerns**: Clear separation between presentation, business logic, and data access
2. **DRY (Don't Repeat Yourself)**: Reusable functions in helpers
3. **KISS (Keep It Simple, Stupid)**: Vanilla PHP without unnecessary complexity
4. **Security First**: Input validation, prepared statements, role-based access
5. **Convention over Configuration**: Standard file naming and structure
6. **Fail Fast**: Early validation and error handling

---

*Last Updated: May 18, 2026*
*Version: 1.0*
