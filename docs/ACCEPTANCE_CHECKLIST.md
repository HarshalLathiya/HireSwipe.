# HireSwipe Phase 1 Acceptance Checklist

## Authentication
- [x] Registration
- [x] Phone OTP verification (local/test OTP)
- [x] Login
- [x] Logout
- [x] Same account can hold both roles

## Employer
- [x] Employer setup wizard
- [x] Logo upload (1 MB)
- [x] Map coordinates
- [x] Post job
- [x] Edit job
- [x] Soft delete job
- [x] Candidate cards
- [x] Candidate rejection persistence
- [x] Search People / Job / Invited / Applied
- [x] Invite candidate for a selected job

## Job seeker
- [x] Job seeker setup wizard
- [x] Experience < age validation
- [x] Ticket validation (1–5)
- [x] Picture upload (1 MB)
- [x] CV upload (PDF, 5 MB)
- [x] Job cards
- [x] Reject persistence
- [x] Apply → Invited / Applied / More Jobs
- [x] Debounced keyword search
- [x] Company preference multi-select

## Matching and interviews
- [x] Mutual interest creates interview
- [x] Accepted invitation creates interview
- [x] External Jitsi meeting URL
- [x] Interview list for both roles

## Account and notifications
- [x] Notification bell/list
- [x] Notification settings persistence
- [x] Profile editing
- [x] CV/profile picture update
- [x] Switch role
- [x] Plans page

## Known Phase 1 configuration dependency
The client still needs to select the production SMS/OTP provider. The local test OTP is intentionally shown during verification so the complete flow can be demonstrated without an external paid service.
