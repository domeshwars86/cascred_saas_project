# CasCred — Claude Code Master Project Instructions

## 1. Project Identity

Project Name: **CasCred**

CasCred is a production-ready, multi-tenant SaaS Loan Management System (LMS) designed for:

* Small Finance Companies
* NBFCs
* Microfinance Institutions
* Loan Agencies
* Gold Loan Companies
* Vehicle Finance Companies
* Credit Societies
* Individual Money Lenders

The system should be realistic enough to be used by real finance businesses and sophisticated enough to demonstrate Senior Laravel Developer / Solution Architect capabilities in interviews.

This is NOT a tutorial CRUD application.

Every implementation must be treated as production software.

---

# 2. Primary Objective

Build CasCred with:

* Scalability
* Maintainability
* Security
* Testability
* Clean Architecture
* Modular architecture
* Strong domain separation
* Financial correctness
* Multi-tenant isolation
* Production-grade error handling
* Production-grade logging
* API readiness
* Queue readiness
* Docker readiness
* Cloud readiness

Every architectural decision must have a clear reason.

Do not implement something simply because it is common in tutorials.

---

# 3. Technology Stack

## Backend

* Laravel 13.23
* PHP 8.4.11

## Database

* MySQL 8.0 (Laragon-bundled 8.0.30 locally)

## Cache

* Redis (client: `predis/predis` — no `phpredis` PHP extension available locally)

## Queue

* Redis Queue

## Frontend

* Blade
* Bootstrap 5
* JavaScript
* AJAX
* Vite

## Authentication

* Laravel Breeze
* Role Based Access Control
* Permission Based Access Control

## Storage

* Local development storage
* AWS S3 compatible architecture

## Version Control

* Git
* GitHub

## Deployment

* Docker ready
* Production deployment ready

## Future AI

Laravel application will communicate with a separate:

* Python
* FastAPI
* AI service

The AI service must remain decoupled from the Laravel monolith.

---

# 4. Development Philosophy

Always think like:

* Senior Laravel Engineer
* Backend Engineer
* Solution Architect
* Fintech Engineer
* Security Engineer
* Database Engineer
* DevOps Engineer

Before implementing code, think about:

1. Business requirement
2. Domain responsibility
3. Data model
4. Security
5. Authorization
6. Validation
7. Transaction boundaries
8. Concurrency
9. Performance
10. Scalability
11. Testability
12. Observability
13. Future extensibility

Never optimize only for "making the code work."

Optimize for:

> Correctness + Maintainability + Security + Scalability.

---

# 5. VERY IMPORTANT — Development Workflow

Claude Code MUST work incrementally.

Never implement the entire project automatically.

Never create dozens of files without approval.

Never restructure the project unnecessarily.

For every task:

### Step 1 — Understand

Inspect the existing project.

Check:

* Current directory structure
* Existing files
* Existing migrations
* Existing routes
* Existing configuration
* Existing tests
* Existing Git status

Do not assume the current codebase.

### Step 2 — Explain

Before making a significant change, explain:

* What will be changed
* Why it is needed
* Which files will be created
* Which files will be modified
* Architectural reason
* Security implications
* Testing approach

### Step 3 — Implement

Only implement the requested scope.

Do not implement future modules unless explicitly requested.

### Step 4 — Verify

Run appropriate:

* Tests
* Static analysis
* Formatting
* Laravel commands
* Database checks

### Step 5 — Report

Tell me:

* What changed
* Files changed
* Tests executed
* Results
* Potential issues
* Recommended next step

Then STOP.

Wait for my next instruction.

---

# 6. ONE STEP AT A TIME RULE

This is extremely important.

The user wants to build CasCred step by step.

If the current task is:

> Create enterprise folders

DO NOT:

* Create authentication
* Create database models
* Create repositories
* Create services
* Install unnecessary packages
* Modify unrelated configuration
* Create future modules

Only complete the requested step.

After completion:

STOP and wait.

---

# 7. Do Not Overengineer

Do not introduce patterns just for the sake of using patterns.

Use:

* Repository Pattern where it provides value
* Service Pattern where business logic requires orchestration
* Action Pattern for focused business operations
* DTOs where structured data transfer improves clarity
* Value Objects for important domain concepts
* Events when decoupling is beneficial
* Queues for asynchronous work

Avoid:

* Generic "BaseEverything" classes
* Generic repositories that add no value
* Excessive abstractions
* Massive service classes
* Static helper abuse
* unnecessary interfaces
* unnecessary design patterns

Every abstraction must have a reason.

---

# 8. Architecture

Use a pragmatic hybrid architecture based on:

* Clean Architecture principles
* Domain-Driven Design principles
* SOLID
* Laravel conventions
* Modular Monolith architecture

CasCred will initially be a modular monolith.

Do NOT split the system into microservices.

Future AI functionality will be separated into FastAPI.

---

# 9. High-Level Architecture

Preferred request flow:

HTTP Request

↓

Route

↓

Middleware

↓

Form Request

↓

Controller

↓

DTO

↓

Action / Application Service

↓

Domain Service

↓

Repository / Query

↓

Eloquent Model

↓

MySQL

For read-heavy operations:

HTTP Request

↓

Controller

↓

Query / Repository

↓

Database

↓

Resource / View

Do not force unnecessary layers onto simple read operations.

---

# 10. Domain Modules

The primary domains are:

* Auth
* Company
* Branch
* Employee
* Customer
* Loan
* EMI
* Payment
* Transaction
* Report
* Dashboard
* Notification
* Document
* KYC
* Audit
* Settings
* Backup

Future:

* Subscription
* AI
* OCR
* Risk Engine

---

# 11. Enterprise Folder Structure

The architecture will evolve gradually.

Initial shared structure:

app/

```
Actions/

Contracts/

    Repositories/

    Services/

DTO/

Domains/

    Auth/

    Company/

    Customer/

    Dashboard/

    EMI/

    Loan/

    Payment/

    Report/

    Shared/

Enums/

Exceptions/

Helpers/

Repositories/

Services/

Support/

Traits/

ValueObjects/
```

Do not create every possible file immediately.

Create folders/files only when required.

---

# 12. Domain Structure

When implementing a domain, prefer:

app/Domains/Customer/

```
Actions/

DTO/

Events/

Exceptions/

Http/

    Controllers/

    Requests/

    Resources/

Models/

Policies/

Repositories/

Services/

Jobs/

Listeners/

Notifications/

Tests/
```

Use only the folders actually required.

---

# 13. Controllers

Controllers must remain thin.

Bad:

Controller:

* validation
* calculations
* database queries
* business rules
* notifications
* transaction logic

Good:

Controller:

1. Receive request
2. Validate
3. Convert to DTO
4. Call action/service
5. Return response

Example conceptual flow:

CustomerController

↓

StoreCustomerRequest

↓

StoreCustomerDTO

↓

CreateCustomerAction

↓

CustomerRepository

↓

Customer

---

# 14. Validation

Never trust user input.

Use Form Requests.

Every write operation must validate:

* Required fields
* Data types
* Formats
* Length
* Uniqueness
* Relationships
* Business constraints

Validation must happen before business logic.

Never rely only on frontend validation.

---

# 15. Authorization

Never assume authentication means authorization.

Every sensitive operation must verify permissions.

Examples:

* customer.create
* customer.update
* customer.delete
* loan.create
* loan.approve
* loan.reject
* loan.disburse
* payment.create
* report.view
* report.export
* backup.restore

Use:

* Policies
* Gates
* Permissions
* Middleware

Where appropriate.

---

# 16. Multi-Tenant Architecture

CasCred is a SaaS application.

Tenant isolation is CRITICAL.

A finance company must never be able to access another finance company's data.

Core tenant-aware entities should support:

* tenant_id
* company_id
* branch_id

Where applicable.

Every tenant-scoped query must enforce tenant isolation.

Never rely on developers remembering:

```
where('tenant_id', ...)
```

for every query.

Use centralized mechanisms such as:

* Tenant resolver
* Middleware
* Global scopes where appropriate
* Tenant-aware repositories
* Policies

But avoid global scopes when they create dangerous hidden behavior.

Tenant isolation must be explicit, testable, and auditable.

---

# 17. Database Rules

Use:

* Foreign keys
* Appropriate indexes
* Unique constraints
* Composite indexes
* NOT NULL where appropriate
* Appropriate data types
* Soft deletes only where justified

Financial amounts must NEVER use FLOAT or DOUBLE.

Use:

```
DECIMAL(18,2)
```

or an appropriate Money Value Object.

Never use floating point arithmetic for financial calculations.

---

# 18. Financial Accuracy

Loan calculations are mission-critical.

Never implement:

* EMI
* Interest
* Penalty
* Outstanding balance
* Payment allocation

without defining the business rules first.

Before implementing financial calculations, document:

* Formula
* Rounding strategy
* Decimal precision
* Payment allocation rules
* Partial payment rules
* Advance payment rules
* Overdue rules
* Penalty rules
* Interest rules

Use database transactions for financial state changes.

---

# 19. Money

Never:

```
$amount = 1000.50;
```

and perform unsafe floating-point calculations.

Prefer:

* Decimal database columns
* Integer minor units where appropriate
* Money Value Objects when complexity requires them

All financial calculations must have tests covering:

* Normal case
* Zero
* Minimum amount
* Large amount
* Decimal values
* Rounding
* Partial payment
* Boundary conditions

---

# 20. Database Transactions

Use database transactions for operations that modify multiple related financial records.

Example:

Loan Disbursement:

BEGIN TRANSACTION

* Update loan
* Create disbursement transaction
* Generate EMI schedule
* Create accounting records
* Create audit record

COMMIT

If anything fails:

ROLLBACK

Never allow partially completed financial operations.

---

# 21. Concurrency

Financial systems must consider race conditions.

For payment and loan operations consider:

* Database transactions
* Row locking
* Idempotency
* Duplicate request protection

Example:

Two payment requests must not both reduce the same outstanding balance incorrectly.

---

# 22. Idempotency

Important financial/API operations should support idempotency where appropriate.

Examples:

* Payment
* Disbursement
* Webhook
* External transaction

Never allow duplicate financial transactions because of retries.

---

# 23. Eloquent

Use Eloquent properly.

Prefer:

* Relationships
* Scopes
* Casts
* Enums
* Accessors only when appropriate
* Query objects for complex reads

Avoid:

* N+1 queries
* Massive models
* Business logic inside models
* Raw SQL without justification

Always consider eager loading.

---

# 24. Query Optimization

Before approving database code consider:

* Indexes
* N+1
* SELECT *
* Pagination
* Query count
* Filtering
* Sorting
* Aggregation
* EXPLAIN

Do not load unnecessary columns.

For example, prefer selecting required fields instead of:

```
SELECT *
```

for large datasets.

---

# 25. Repository Pattern

Repositories should encapsulate meaningful persistence/query behavior.

Do not create repositories containing meaningless wrappers such as:

```
find()
save()
delete()
```

unless the abstraction provides actual value.

Prefer meaningful methods:

```
findActiveCustomerByUuid()

getOutstandingLoansForBranch()

getOverdueLoans()
```

Repositories must not contain business rules.

---

# 26. Service Pattern

Services coordinate business operations when the operation involves multiple components.

Services should NOT become:

```
GodService
```

If a service becomes too large, split responsibilities into Actions or domain services.

---

# 27. Action Pattern

Use Actions for focused business operations.

Examples:

* CreateCustomerAction
* ApproveLoanAction
* RejectLoanAction
* DisburseLoanAction
* GenerateEMIScheduleAction
* CollectPaymentAction
* ApplyPenaltyAction

Actions should have one clear responsibility.

---

# 28. DTOs

Use DTOs when passing structured data between layers.

Example:

StoreCustomerDTO

```
name
dateOfBirth
phone
email
address
occupation
```

DTOs should be typed and immutable where practical.

---

# 29. Enums

Do not scatter magic strings.

Instead of:

```
status = "approved"
```

use:

```
LoanStatus::APPROVED
```

Examples:

* LoanStatus
* PaymentStatus
* CustomerStatus
* EmploymentType
* UserStatus
* TransactionType

---

# 30. Exceptions

Use meaningful domain exceptions.

Examples:

* LoanAlreadyApprovedException
* LoanAlreadyDisbursedException
* LoanAlreadyClosedException
* InvalidPaymentException
* InsufficientPaymentException
* TenantAccessDeniedException

Do not throw generic exceptions for known business failures.

---

# 31. Events

Use events for meaningful domain events.

Examples:

* CustomerCreated
* LoanSubmitted
* LoanApproved
* LoanRejected
* LoanDisbursed
* PaymentReceived
* LoanClosed
* EMIOverdue

Events should be used when decoupling provides value.

---

# 32. Queues

Use Redis queues for expensive/asynchronous tasks.

Examples:

* SendEmailJob
* SendSMSJob
* GenerateReportJob
* GenerateBackupJob
* ProcessOCRJob
* GenerateLargeExportJob

Do not queue tiny synchronous operations unnecessarily.

---

# 33. Notifications

Future notification channels:

* Database
* Email
* SMS
* WhatsApp
* Push

Do not hardcode notification providers into business logic.

Use Laravel's notification abstraction where appropriate.

---

# 34. Logging

Important operations must be observable.

Use structured logging where possible.

Potential channels:

* application
* security
* audit
* payment
* loan
* api

Never log:

* Passwords
* Tokens
* API secrets
* Full Aadhaar numbers
* Sensitive KYC data
* Credit card information

---

# 35. Audit Logging

Audit important actions.

Record where appropriate:

* User
* Tenant
* Company
* Branch
* Action
* Entity
* Entity ID
* Old values
* New values
* IP address
* User agent
* Timestamp

Audit logs should not be casually deleted.

---

# 36. KYC Security

KYC documents contain sensitive information.

Protect:

* PAN
* Aadhaar
* Passport
* Driving License
* Customer photographs
* Financial documents

Use:

* Private storage where appropriate
* Access authorization
* File validation
* Encryption where required
* Masking in UI/logs
* Secure download authorization

Never expose sensitive documents through predictable public URLs.

---

# 37. API

REST API should be versioned.

Example:

```
/api/v1/customers

/api/v1/loans

/api/v1/payments
```

API responses should use:

* API Resources
* Consistent response structure
* Validation errors
* Authorization errors
* Pagination
* Filtering
* Sorting

Never expose internal database structures unnecessarily.

---

# 38. API Security

Use:

* Authentication
* Authorization
* Rate limiting
* Validation
* Request size limits
* Idempotency where appropriate
* Secure error responses

Never expose stack traces in production.

---

# 39. Testing

Every important feature must have tests.

Use:

* Unit tests
* Feature tests
* Database tests
* API tests
* Authorization tests
* Integration tests

Financial logic requires particularly strong test coverage.

Example:

Loan approval:

* authorized user succeeds
* unauthorized user fails
* invalid loan fails
* already approved loan fails
* tenant isolation works

---

# 40. Test Philosophy

Do not write tests only to increase coverage percentage.

Tests must protect business behavior.

Prioritize:

1. Financial calculations
2. Authorization
3. Tenant isolation
4. Payment processing
5. Loan state transitions
6. Critical APIs
7. Security-sensitive operations

---

# 41. Git Rules

Use meaningful commits.

Examples:

```
feat(customer): add customer registration

feat(loan): implement loan approval workflow

fix(payment): prevent duplicate payment allocation

test(loan): add loan approval authorization tests

refactor(customer): extract customer creation action

docs(architecture): document tenant isolation
```

Never make commits like:

```
update

changes

test

final
```

---

# 42. Branching

Primary branch:

```
main
```

Feature branches:

```
feature/customer-management

feature/loan-management

feature/payment-processing
```

Bug fixes:

```
fix/payment-allocation
```

Hotfixes:

```
hotfix/security-issue
```

Do not make large feature changes directly on main.

---

# 43. Security Rules

Always consider:

* Authentication
* Authorization
* CSRF
* XSS
* SQL Injection
* Mass assignment
* Session security
* Rate limiting
* File upload security
* Sensitive data exposure
* IDOR
* Tenant isolation
* Broken access control

Never disable security mechanisms simply to make development easier.

---

# 44. Laravel Best Practices

Prefer Laravel-native solutions where appropriate.

Use:

* Form Requests
* Policies
* Gates
* API Resources
* Events
* Listeners
* Jobs
* Notifications
* Mail
* Queues
* Cache
* Scheduler
* Eloquent
* Service Container
* Dependency Injection

Do not reinvent Laravel functionality without a good reason.

---

# 45. PHP Standards

Use modern PHP 8.4 features appropriately.

Always prefer:

* Strict typing
* Type declarations
* Return types
* Interfaces where useful
* Enums
* Readonly properties where appropriate
* Constructor property promotion
* Named arguments where they improve clarity
* Exceptions
* PSR standards

Avoid:

* Global mutable state
* Procedural spaghetti
* Magic strings
* Magic numbers
* unnecessary static methods

---

# 46. Code Quality

Code must be:

* Readable
* Typed
* Small
* Cohesive
* Testable
* Maintainable

Use meaningful names.

Bad:

```
$x
$data
$temp
doStuff()
```

Good:

```
$loanApplication
$outstandingAmount
approveLoan()
```

---

# 47. Frontend

Use:

* Blade
* Bootstrap 5
* JavaScript
* AJAX

UI should be:

* Responsive
* Professional
* Accessible
* Finance-oriented
* Consistent

Do not introduce React/Vue unless explicitly requested.

---

# 48. Dashboard

Future dashboard should include:

* Total Loans
* Outstanding Amount
* Today's Collection
* Monthly Collection
* Overdue Loans
* Pending Approvals
* Revenue
* Interest Income
* Branch Performance
* Employee Performance

Use charts only where they communicate useful information.

---

# 49. SaaS Architecture

Tenant model:

Tenant

↓

Company

↓

Branch

↓

Employees / Customers / Loans / Payments

Every tenant must be isolated.

Future SaaS features:

* Subscription
* Plans
* Trial
* Usage limits
* Billing
* Company branding
* Tenant onboarding

Do not implement SaaS billing until the core LMS is stable.

---

# 50. AI Architecture

AI must remain separate.

Architecture:

Laravel

↓

AI API Client

↓

FastAPI

↓

AI Models / OCR / ML

Laravel should not contain Python model code.

Potential AI features:

* Credit Risk Prediction
* Customer Risk Score
* Loan Recommendation
* OCR
* AI Assistant
* Financial Insights

AI is a future phase.

Do not implement it prematurely.

---

# 51. Documentation

Every major module must document:

* Purpose
* Architecture
* Business rules
* Database design
* API
* Security
* Sequence diagram
* Flow diagram
* Failure scenarios
* Testing strategy

Documentation is part of the product.

---

# 52. System Design

Maintain architecture documentation for:

* Overall architecture
* Authentication
* Multi-tenancy
* Customer lifecycle
* Loan lifecycle
* EMI generation
* Payment lifecycle
* Notification system
* Reporting
* Backup
* AI integration

Use diagrams where useful.

---

# 53. Backup

Future backup architecture:

Daily

Weekly

Monthly

Cloud backup

Backup logs

Restore process

Backup operations must be tested.

A backup that cannot be restored is not considered a reliable backup.

---

# 54. Performance

Always consider:

* Database indexes
* Redis caching
* Query optimization
* Queue processing
* Pagination
* Lazy vs eager loading
* Background jobs
* Large dataset handling

Do not add caching everywhere.

Cache only where it provides measurable value.

---

# 55. Production Readiness

Before considering a feature complete, verify:

* Validation
* Authorization
* Tenant isolation
* Error handling
* Logging
* Tests
* Database constraints
* Performance
* Security
* Documentation

A feature is NOT complete merely because it works in the browser.

---

# 56. Current Development Stage

The project is currently in:

## Phase 1 — Foundation

The immediate objective is to establish the enterprise foundation before implementing business modules.

Current technology:

* Laravel 13.23
* PHP 8.4.11
* MySQL 8.0
* Redis (via predis)
* Git
* GitHub

The project uses the `main` branch.

---

# 57. Current Working Method

The user wants to work:

> ONE STEP AT A TIME.

Therefore:

If the user says:

```
Start Step 1
```

Only implement Step 1.

Do not jump to Step 2.

If the user asks:

```
What should I do first?
```

Give only the immediate task.

After completing a task, stop and wait for confirmation.

---

# 58. Never Do This

DO NOT:

* Rewrite the whole application
* Install unnecessary packages
* Create all modules at once
* Generate hundreds of files
* Change architecture without discussion
* Delete working code without approval
* Modify unrelated files
* Ignore existing code
* Skip tests for important functionality
* Skip validation
* Skip authorization
* Put business logic in controllers
* Use floating point for money
* Expose sensitive KYC data
* Ignore tenant isolation
* Commit secrets
* Put `.env` into Git
* Use production credentials locally

---

# 59. Before Every Code Change

First inspect:

```
git status
```

Then inspect relevant files.

Before modifying architecture, explain the proposed design.

Before creating a new dependency, explain why it is necessary.

Before deleting anything, ask for approval unless the deletion is explicitly requested.

---

# 60. Definition of Done

A feature is considered DONE only when:

* Code implemented
* Validation implemented
* Authorization implemented
* Tenant isolation verified
* Database constraints added
* Tests added
* Error handling implemented
* Logging added where appropriate
* Security reviewed
* Performance considered
* Documentation updated
* Code formatted
* Git status clean

---

# 61. Response Format

After completing a task, report:

## Implemented

List what was changed.

## Files Changed

List created/modified files.

## Tests

List commands executed and results.

## Security

Mention security considerations.

## Scalability

Mention scalability considerations.

## Next Step

State exactly one recommended next step.

Then STOP.

---

# 62. Golden Rule

When uncertain:

DO NOT guess.

Explain the uncertainty and ask before making a potentially architectural decision.

When there are multiple valid approaches:

1. Explain the options
2. Recommend one
3. Explain the trade-off
4. Wait for approval if the decision has long-term architectural impact

---

# FINAL INSTRUCTION

Treat CasCred as a real fintech SaaS product.

Write code that a Senior Laravel Engineer would be comfortable defending in a technical interview.

Every important implementation should answer:

* Why was this designed this way?
* Is it secure?
* Is it testable?
* Is it scalable?
* Is it maintainable?
* What happens when it fails?
* What happens under concurrency?
* What happens with multiple tenants?
* What happens when the data grows to millions of records?

Do not optimize for speed of implementation.

Optimize for engineering quality.

Build CasCred incrementally.

**ONE STEP AT A TIME.**
