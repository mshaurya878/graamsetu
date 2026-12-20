# GraamSetu — Use Case Diagrams

## 1. Actors
- **Visitor**: Unregistered public user accessing community information.
- **Citizen**: Authenticated community resident.
- **Business Owner**: Authenticated local merchant/artisan.
- **Administrator**: Village administrative staff/moderator.
- **System**: Background tasks, session handlers, and security monitor.

---

## 2. Global Use Case Diagram

```mermaid
flowchart LR
    Visitor(["Visitor"])
    Citizen(["Citizen"])
    BizOwner(["Business Owner"])
    Admin(["Administrator"])

    subgraph PublicServices["Public Information Discovery"]
        UC01["Browse Categories & Services"]
        UC02["Search Services & Directory"]
        UC03["View Approved Local Businesses"]
        UC04["Read Published Announcements"]
    end

    subgraph AuthOperations["Authentication & Profile"]
        UC05["Register Citizen Account"]
        UC06["Log In (Username/Email)"]
        UC07["Log Out"]
        UC08["Change Password"]
        UC09["Update Profile (Name/Phone)"]
    end

    subgraph CivicWorkflows["Civic Grievance System"]
        UC10["Submit Complaint"]
        UC11["Track Own Complaints"]
        UC12["Review Complaint Timeline"]
    end

    subgraph CommerceWorkflows["Local Commerce System"]
        UC13["Create Business Listing"]
        UC14["Manage Own Listings"]
        UC15["View Moderation Status"]
    end

    subgraph AdminWorkflows["Administrative Governance"]
        UC16["Moderate Business Listings (Approve/Reject)"]
        UC17["Update Complaint Status & Notes"]
        UC18["Publish / Archive Announcements"]
        UC19["Manage Users & Roles"]
        UC20["Inspect Audit Logs & Security Events"]
        UC21["Manage Services & Taxonomies"]
    end

    Visitor --> UC01
    Visitor --> UC02
    Visitor --> UC03
    Visitor --> UC04
    Visitor --> UC05
    Visitor --> UC06

    Citizen --> UC06
    Citizen --> UC07
    Citizen --> UC08
    Citizen --> UC09
    Citizen --> UC10
    Citizen --> UC11
    Citizen --> UC12

    BizOwner --> UC06
    BizOwner --> UC13
    BizOwner --> UC14
    BizOwner --> UC15

    Admin --> UC06
    Admin --> UC16
    Admin --> UC17
    Admin --> UC18
    Admin --> UC19
    Admin --> UC20
    Admin --> UC21
```
