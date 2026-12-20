# GraamSetu — Component & Deployment Architecture

```mermaid
flowchart TB
    subgraph ClientTier["Client Tier (User Browser)"]
        HTML["Semantic HTML5 Templates"]
        CSS["Design Token CSS (Variables, Reset, Components, Pages)"]
        JS["Vanilla JS Modules (app.js, navigation.js, search.js, forms.js)"]
    end

    subgraph WebServerTier["Web Server Tier (Apache 2.4 / XAMPP)"]
        VHost["Apache VirtualHost / Port 80"]
        PubHtaccess["public/.htaccess (Security Headers, URL Rewriting)"]
        FC["public/index.php (Front Controller)"]
    end

    subgraph AppTier["Application Tier (PHP 8.2+ Runtime)"]
        subgraph RoutingMiddleware["Routing & Middleware"]
            Router["app/Support/Router.php"]
            AuthMid["app/Middleware/AuthMiddleware.php"]
        end

        subgraph Controllers["Controller Components"]
            HomeCtrl["HomeController"]
            AuthCtrl["AuthController"]
            CompCtrl["ComplaintController"]
            BizCtrl["BusinessController & BusinessOwnerController"]
            AnnCtrl["AnnouncementController"]
            AdminCtrl["AdminController"]
        end

        subgraph CoreServices["Domain Services"]
            AuthSvc["app/Services/AuthService.php (Progressive Lockout Engine)"]
            SessMgr["app/Support/Session.php (Session Lifecycle)"]
            Helpers["app/Support/helpers.php (Sanitization, Escaping, CSRF)"]
        end

        subgraph Repositories["Data Repositories (PDO)"]
            UserRepo["UserRepository"]
            CompRepo["ComplaintRepository"]
            BizRepo["BusinessRepository"]
            ServRepo["ServiceRepository"]
            AnnRepo["AnnouncementRepository"]
            AuditRepo["AuditLogRepository"]
        end
    end

    subgraph DataTier["Data Tier (MariaDB 10.4 / Port 3307)"]
        DB[(graamsetu_db)]
        UsersTbl[("users & roles & user_roles")]
        CompTbl[("complaints & complaint_updates")]
        BizTbl[("businesses & categories & services")]
        AuditTbl[("audit_logs & login_security_events")]
    end

    subgraph StorageTier["Secure Private Storage (Outside Web Root)"]
        LogDir["storage/logs/app.log"]
        PrivDir["storage/private/"]
        UploadDir["storage/uploads/"]
        RootHtaccess[".htaccess (Deny all from public web)"]
    end

    ClientTier -->|HTTP / HTTPS| VHost
    VHost --> PubHtaccess
    PubHtaccess --> FC
    FC --> Router
    Router --> AuthMid
    AuthMid --> Controllers
    Controllers --> CoreServices
    Controllers --> Repositories
    CoreServices --> Repositories
    Repositories -->|PDO Prepared Statements| DB
    DB --- UsersTbl
    DB --- CompTbl
    DB --- BizTbl
    DB --- AuditTbl
    CoreServices -.->|Write audit / error logs| LogDir
    RootHtaccess -.->|Blocks direct access| StorageTier
```
