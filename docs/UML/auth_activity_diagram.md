# GraamSetu — Authentication & Progressive Lockout Activity Diagram

```mermaid
flowchart TD
    Start(["User submits Login credentials (username/password)"]) --> PreCheck{"Is account currently locked in DB?"}
    
    PreCheck -- "Yes (Current Time < Lock Expiry)" --> RejectLocked["Return generic locked message immediately\n(No password check, prevent CPU exhaustion)"]
    RejectLocked --> EndFailed(["Access Denied"])

    PreCheck -- "No / Lock Expired" --> UserLookup{"Does user exist in users table?"}

    UserLookup -- "No" --> TimingDefense["Execute password_verify against dummy bcrypt hash\n(Neutralize timing enumeration attack)"]
    TimingDefense --> RecordFailNonExist["Record login_failure in login_security_events"]
    RecordFailNonExist --> CalcLockNonExist{"Consecutive failures >= 3?"}
    CalcLockNonExist -- "Yes" --> TriggerLock1["Activate lockout (5m for 3 fails, 1h for 6 fails)"]
    CalcLockNonExist -- "No" --> ReturnGenericFail["Return 'Invalid username or password.'"]
    TriggerLock1 --> ReturnGenericFail
    ReturnGenericFail --> EndFailed

    UserLookup -- "Yes" --> VerifyPW{"password_verify(submitted, hash)?"}

    VerifyPW -- "False" --> RecordFailExist["Record login_failure in login_security_events"]
    RecordFailExist --> CalcLockExist{"Consecutive failures >= 3?"}
    CalcLockExist -- "Yes" --> TriggerLock2["Activate lockout (5m for 3 fails, 1h for 6 fails)"]
    CalcLockExist -- "No" --> ReturnGenericFail2["Return 'Invalid username or password.'"]
    TriggerLock2 --> ReturnGenericFail2
    ReturnGenericFail2 --> EndFailed

    VerifyPW -- "True" --> StatusCheck{"Is user status 'active' or 'pending'?"}
    StatusCheck -- "No (suspended/disabled)" --> ReturnGenericFail3["Return 'Invalid username or password.'"]
    ReturnGenericFail3 --> EndFailed

    StatusCheck -- "Yes" --> RecordSuccess["Record login_success in login_security_events\n(Resets consecutive failure counter)"]
    RecordSuccess --> UpdateLastLogin["Update users.last_login_at = NOW()"]
    UpdateLastLogin --> RegenSession["session_regenerate_id(true)\n(Prevent session fixation)"]
    RegenSession --> PopulateSession["Store user_id, username, roles in Session"]
    PopulateSession --> RedirectUser["Redirect to Dashboard / Requested Page"]
    RedirectUser --> EndSuccess(["Authenticated Session Active"])
```
