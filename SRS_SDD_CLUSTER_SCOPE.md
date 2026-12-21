# VFSTR Admissions CRM — SRS & SDD Scope Clustering

**Source Documents:**
- *VFSTR Admissions CRM – Software Requirements Specification* (26 pages)
- *VFSTR Admissions CRM – System Design Document* (18 pages)

---

## Cluster 1: What We ARE Implementing (Current Laravel CRM)

| Area / SRS Ref | Points Included in Our CRM | Current Implementation / Notes |
|---|---|---|
| **Identity & Access** (`FR-RBAC`) | Role-based access & dynamic menus, role switcher, OTP authentication, audit/error logging | `master.roles`, `master.menus`, `master.menu_access_roles`, `CheckRole`, `master.system_error_logs`, `loguserid` / `logdatetime` / `ipaddress` |
| **Lead Management** (`FR-LM`) | Lead capture, Excel/CSV bulk upload, round-robin auto-allocation & manual allocation, lead-to-application tracking, search & filters | `LeadsBulkUpload`, `leads:auto-allocate` (every 15 min), `TelecallerLead`, `TelecallerLeadTask` |
| **Telecalling — Basic** (`FR-TC-03, 04, 09`) | Telecaller lead list & disposition/stage task logging, stage completion tracking, telecaller KPI dashboard | `TelecallerLeadTask`, `/leads/leadsdetails`, `/kpi/telecallerkpi` |
| **Applications & Fees** (`FR-AP`, `IR-10`) | Student registration & multi-step online application form (Personal, Academic, Document Upload), unique application number, online fee payment, coupons/discounts, application status tracking | `CrmStudentRegistration`, `StudentPersonalInfo`, `StudentAcademicDetail`, `StudentUpload`, **PayU** (`PayUController`, `PayDetail`, `ReceiptDetail`), `DiscountCouponController`, `/crm/stddata`, `/exam/TotalDetails` |
| **VSAT Exam Slots & Export** (`FR-VS-01, 02, 03`) | Exam slot booking, staff slot calendar & `examcode`/`resumecode`/contact entry, booked slot ledger, fixed-format 21-column `.xlsx` export for VSAT upload, automated 5:01 PM tomorrow exam-slot SMS | `finance.exam_schedule`, `/exam/Emp-slots` (`crm.emp_exam_slots`), `/exam/examslotdata`, `/exam/vsat-uploaddata`, `exam:send-tomorrow-slot-sms` |
| **Messaging** (`FR-CH-01, 05, 06`, `IR-07, 09`) | **SMS** via JioCX DLT (OTP, Admission, Exam Slot Reminder `1777179610498632681`), **WhatsApp** via SmartPing, **Email** via SMTP (`Office365`), **MS Teams** alerts | `SmsService` (`master.smslogs`), `WhatsAppService` (`master.wapp_logs`) |
| **Dashboards & Exports** (`FR-DB`) | Student KPI, Telecaller KPI, Leads KPI, Error Logs KPI, Counsellor Stage Completion, TotalDetails, CSV & `.xlsx` exports | `/kpi/*`, `/leads/leadsdetails`, `/exam/TotalDetails`, `/exam/examslotdata`, `/exam/vsat-uploaddata` |

---

## Cluster 2: What We ARE NOT Implementing (Out of Scope)

| Area / SRS & SDD Ref | Points NOT Being Implemented |
|---|---|
| **Architecture & Tech Stack Rewrite** (SDD Sec. 2–4, 12–13) | Microservices / React + Next.js + Java Spring Boot / NestJS, Temporal/Camunda workflow engine, Drools rules engine, Kafka/SQS event bus, OpenSearch, ClickHouse/Redshift, S3, Keycloak SSO, Kubernetes/EKS multi-AZ DR (staying on **Laravel 13 + PostgreSQL 18 + Blade**). |
| **Marketing & Campaigns** (`FR-CM-01..11`, `IR-01..04`) | Meta/Google Ads lead sync & spend APIs, UTM/QR campaign builder, CPL/CPA/CPAd/ROI attribution, school-visit QR attendance, referral rewards, social listening, aggregator APIs (Shiksha, CollegeDunia, Careers360). |
| **Cloud Telephony & Auto-Dialler** (`FR-TC-01, 02, 05..08, 10..12`, `IR-05`) | Exotel/Knowlarity/Ozonetel click-to-call with virtual numbers, preview/progressive/predictive dialler, call recordings, IVR routing, missed-call auto-lead, AI call-scoring/transcription, agent login-hour tracking, offline Android mobile app. |
| **AI Voice Calling** (`FR-AI-01..10`, `IR-06`) | Outbound/inbound AI voice bots (Telugu/Hindi/English), warm human transfer, AI knowledge base, transcripts/sentiment, A/B voice testing. |
| **AI Chatbots & Shared Inbox** (`FR-SS-02, 03, 04`, `FR-CH-02`, `FR-DB-08`) | WebSocket shared WhatsApp team inbox, LLM intent-based WhatsApp & website chatbots, helpdesk ticketing, natural-language BI queries. |
| **OCR, DigiLocker & Verification Desk** (`FR-AP-04, 06, 07, 09`, `FR-DV-01..10`, `IR-12`) | Rules-engine eligibility checker, offline paper-form serial inventory, side-by-side verification desk, OCR (Textract/Document AI), DigiLocker fetch, duplicate-document hash fraud flags, supervisor 10% random audit & 24h SLA escalation. |
| **VSAT Exam Engine Sync & Ranks** (`FR-VS-04..12`, `IR-11`) | Live API push/pull with exam vendor (attendance, scores, malpractice flags), mock tests, PDF+QR hall ticket generation, score normalization, rank publishing, scholarship slabs, re-evaluation/grievances. |
| **Counselling, Seat Matrix & ERP Hand-off** (`FR-CO-01..11`, `FR-AD-01..09`, `IR-13, 14`) | Counselling slot booking, live `programme × branch × quota` seat matrix with row-lock allotment & waitlist promotion, spot-counselling tokens, digitally signed offer letters, automated ERP/SIS/LMS/Hostel/Transport/Tally hand-off, UGC refund workflow. |
| **Visual Workflow Builder & Approvals** (`FR-WF-01..05`, `FR-RBAC-03, 05`) | No-code trigger/condition/action builder, multi-level Dean/Director approval limits & delegation, automated SLA breach escalations. |
| **Enterprise Security, DPDP & Scale** (`FR-RBAC-02, 06, 08`, `NFR-01..16`) | Field-level PII masking + unmask logging, KMS column-level encryption, DPDP consent ledger & automated 3-year erasure, >500-row export approval & watermarking, 2 lakh msgs/hr auto-scaling & annual pen-testing. |

