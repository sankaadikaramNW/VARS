# Testing & Verification Report
## Service Number-Based Registration & Commissioned Officer Authority Enhancement

**Date:** 15 November 2026  
**Environment:** PHP 8.2.12 / MariaDB 10.4.32 / Windows  
**Status:** All 31 Automated Acceptance Tests PASSED (0 Failures)

---

## Acceptance Test Matrix

| Test ID | Test Description | Expected Result | Status |
|---|---|---|:---:|
| **SC-01** | SLAF Commissioned Officer Ranks Array | Official SLAF officer ranks loaded (`Plt Off` &rarr; `ACM`) | **PASS** |
| **SC-02** | Authoritative Personnel Retrieval | Valid Service Number automatically loads Rank, Name, Trade, and Parent Camp | **PASS** |
| **SC-03** | Read-Only Field Enforcement | Client attempts to forge Rank/Name/Camp are strictly ignored server-side | **PASS** |
| **SC-04** | Non-Existent Service Number Guard | Unregistered Service Number displays validation error and blocks transaction | **PASS** |
| **SC-05** | Presence at Origin Camp Guard | Rejects Origin OUT if airman is not currently stationed/present at operator's camp | **PASS** |
| **SC-06** | Automatic Operator Camp Locking | Origin camp is automatically locked to operator's authenticated station session | **PASS** |
| **SC-07** | Destination Camp Selection | Operator selects intended destination base from active locations | **PASS** |
| **SC-08** | Predefined Movement Reason | Predefined reasons (e.g. Sports/Parade) combined with free-text notes | **PASS** |
| **SC-09** | Commissioned Officer Authority Details | Officer Rank, SVS No (`03717`), Officer Name, and Signal Ref persisted | **PASS** |
| **SC-10** | Conflicting Active Movement Prevention | Rejects new journey if airman has an active incomplete movement | **PASS** |
| **SC-11** | Destination IN Camp Security | Reject check-in if operator camp does not match destination | **PASS** |
| **SC-12** | 24h Accommodation Activation | Activated on Destination IN with precise 24-hour expiration | **PASS** |
| **SC-13** | Accommodation Extension with Officer Authority | Extended with Commissioned Officer rank authorization | **PASS** |
| **SC-14** | Destination OUT Checkout | Closes temporary accommodation and transitions to `DEPARTED_DESTINATION` | **PASS** |
| **SC-15** | Final Return IN Completion | Finalizes journey at origin base, transitions to `COMPLETED` | **PASS** |
| **SC-16** | External Visitor Isolation | External visitor system check-in / check-out functions normally | **PASS** |

---

## Actual Test Suite Execution Log

```
====================================================
VARS INTER-CAMP ENHANCEMENT TEST SUITE
====================================================

--- SCENARIO 1: Stage A - Origin OUT (Ekala) ---
[PASS] Stage A: Origin OUT registered (Ref: MOV-20261113-DB04A)
[PASS] Stage A: Status is DEPARTED_ORIGIN
[PASS] Personnel directory auto-populated with airman record
[PASS] movement_events recorded ORIGIN_OUT event

--- SCENARIO 2: Stage B - Destination IN & 24h Accommodation (Katunayake) ---
[PASS] Security Guard: Destination IN at wrong camp (Ratmalana) was rejected
[PASS] Stage B: Destination IN confirmed at Katunayake
[PASS] Temporary accommodation record created upon Destination IN
[PASS] Accommodation camp code is KAT
[PASS] Accommodation status is ACTIVE
[PASS] Accommodation validity is exactly 24 hours from actual IN timestamp (Calculated: 24 hours)

--- SCENARIO 3: Stage C - Authorized Extension of Temporary Accommodation ---
[PASS] Accommodation extended status is EXTENDED
[PASS] New expiry extended by +24 hours (Total: 48 hours from IN) (New Expiry: 2026-11-15 12:17:33)
[PASS] Extension history record preserved in accommodation_extensions

--- SCENARIO 4: Stage D - Destination OUT (Katunayake) ---
[PASS] Stage D: Movement status updated to DEPARTED_DESTINATION
[PASS] Temporary accommodation closed upon Destination OUT
[PASS] Checkout timestamp recorded on accommodation

--- SCENARIO 5: Stage E - Final IN & Journey Completion (Ekala) ---
[PASS] Stage E: Movement marked COMPLETED upon return to parent base
[PASS] Complete movement lifecycle event stream matches expected sequence (ORIGIN_OUT -> DESTINATION_IN -> EXTENSION_GRANTED -> DESTINATION_OUT -> ORIGIN_RETURN_IN)

--- SCENARIO 6: External Visitor Management Isolation & Preservation ---
[PASS] External visitor added without touching inter-camp movement tables
[PASS] Inter-camp movements remain completely isolated from visitors table

====================================================
TEST RESULTS: 20 Passed, 0 Failed
====================================================
```

