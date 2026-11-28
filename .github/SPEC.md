# Role & Objective
Act as a Senior Full-Stack Laravel & Vue 3 Architect. Build a production-ready, full-stack **Gated E-Commerce Workshop & Cohort Learning Platform** for **"Our Learning Corner"** (*"A Safe Space to Grow"* — led by a Filipino Speech-Language Pathologist, Teacher Jacq) using **Laravel (latest), Vue 3 (Composition API `<script setup>`), Inertia.js, and Tailwind CSS**.

The platform spans four connected experiences:
1. **Public Information, Landing & Course Catalog Page (`/`)** — Warm, family-centered, neurodiversity-affirming SLP brand presence with workshop enrollment & checkout.
2. **E-Commerce Checkout & Auth Flow (`/checkout`, `/login`, `/register`)** — Account creation, local/international payment processing, and automatic Stage 1 enrollment provisioning.
3. **Parent / Participant Gated Workshop Portal (`/dashboard`)** — A strict 3-stage gated onboarding dashboard, screening form, time-gated Zoom links, recordings, handouts, and Saved Resources.
4. **Teacher Jacq Admin Management Portal (`/admin/*`)** — Complete backend management for screening reviews, cohort assignments, sessions, materials, orders, and dynamic intake forms.

---

# 1. Public Information & Landing Page (`/`)
Design a warm, inviting, accessible public landing and information page (`Welcome.vue`) inspired by **Our Learning Corner ("A Safe Space to Grow")** using an organic, family-friendly palette (soft warm cream `#FDFBF7`, sage/teal accents, coral/terracotta primary CTAs, rounded cards, and clean typography):

1. **Sticky Navigation Bar:**
   - Brand logo & tagline: *Our Learning Corner — "A Safe Space to Grow"*.
   - Anchor links: `About Teacher Jacq`, `Workshops & Programs`, `How It Works`, `FAQs`, `Contact`.
   - Auth actions: `Parent Login` button (opens login modal or navigates to `/login`) and `Enroll Now` primary CTA.
2. **Hero Section:**
   - Warm, empowering headline tailored for Filipino families and caregivers supporting children's speech, language, and communication development at home.
   - Dual CTAs: `Explore Workshops` (scrolls to catalog) and `How Enrollment Works` (explains the 3-step gated screening & cohort matching).
   - Trust badges (e.g., *PRC-Licensed Filipino SLP*, *Small Group Cohort Matching*, *3-Month Replay Access*, *Parent-Friendly Home Strategies*).
3. **About Teacher Jacq & Philosophy Section:**
   - Interactive tab switcher between **"Our Mission & Approach"** (neurodiversity-affirming, play-based, practical home strategies in English/Taglish) and **"About Teacher Jacq"** (credentials, clinical background, and why workshops group families by communication profile).
4. **Interactive "How Our 3-Step Workshop Flow Works" Explainer:**
   - Visual 3-card walkthrough setting parent expectations before purchase:
     1. *Register & Pay* -> Instant portal access.
     2. *Complete Screening Form* -> Share your child's communication profile for review by Teacher Jacq.
     3. *Get Matched & Join Live* -> Receive your group assignment (e.g., *Nonconversant Group*), Zoom schedule, and tailored handouts.
5. **Workshop & Course Catalog Section (Dynamic from `workshops` table):**
   - Filter tabs (`All Programs`, `Upcoming Cohorts`, `Parent Coaching`, `Self-Paced / Replay`).
   - Workshop cards displaying: Title, target age/communication profile, session dates/times (`Philippine Time`), price in PHP (`₱`), remaining slots, and `Enroll in Workshop →` button (triggers account registration/login + checkout modal/page).
6. **Parent Testimonials & Interactive FAQ Accordion:**
   - Real-world parent feedback cards.
   - Expandable FAQ accordion covering: *Why is there a screening form?*, *How are groups assigned?*, *What if I miss a live Zoom session?*, *How long do I have access to recordings and handouts?*, and *Accepted payment methods (GCash, Maya, Bank Transfer, Cards)*.
7. **Contact & Footer:**
   - Contact inquiry card / direct email (`teacherjacq@ourlearningcornerslp.com`), social links, privacy policy, and quick links to Parent Login.

---

# 2. Core Domain & 3-Stage Gated State Machine
Every paid workshop enrollment (`enrollments` table) is governed by a strict 3-stage state machine (`onboarding_stage`):

- **Stage 1: `registered_pending_form` (After Registration & Payment)**
  - **Trigger:** User registers/logs in and completes checkout payment (verified via payment webhook or admin manual payment verification).
  - **Parent Dashboard UI:**
    - `Registration Status`: Badge `Registered` (Green).
    - `Screening Form`: Badge `Required` (Pink) + active CTA button `Complete Screening Form →`.
    - `Your Assigned Group`: `Not yet assigned`.
    - `Recording Access`: `Not yet available`.
    - `Your Workshop Sessions` & `Your Learning Materials`: All cards visibly **Locked** with helper text stating details appear after group assignment.
  - **Security:** Backend Policies MUST block access to session Zoom links, handouts, and recordings.

- **Stage 2: `under_review` (After Screening Form Submission)**
  - **Trigger:** Parent submits the dynamic screening intake form.
  - **Parent Dashboard UI:**
    - `Screening Form`: Badge `Under Review` (Orange/Amber) with confirmation text: *"Thank you for completing the screening form! We'll review your responses and assign you to a group soon."*
    - Sessions and Learning Materials remain **Locked**.

- **Stage 3: `group_assigned` (Active Cohort Access)**
  - **Trigger:** Admin reviews the screening responses and assigns the enrollment to a specific cohort (`workshop_group_id`).
  - **Parent Dashboard UI:**
    - `Screening Form`: Badge `Completed` (Green) + submission date.
    - `Your Assigned Group`: Displays cohort badge (e.g., `Nonconversant Group`) + assignment date.
    - `Recording Access`: Displays duration (e.g., `3 Months Access`) + explicit expiration date (`Valid until [Date]`).
    - `Your Workshop Sessions`: Unlocks scheduled sessions for the assigned group (Date, Day, Title, Time in `Philippine Time`, Status badge `Upcoming` / `Not Started`).
      - **Time-Gated Join Button:** `Join Now` button remains disabled until `join_opens_minutes_before` (default: 60 minutes before `starts_at`) and closes after `ends_at`.
    - `Your Learning Materials`: Unlocks `Session Recordings` (shows *"Available within 24 hours after the live session"* until published, and locks again after `recording_expires_at`), `Handouts` (group-specific PDFs/files), and `Additional Resources` (guides/links). Include a footer notice that handouts and additional resources remain accessible permanently even after recording access expires.

---

# 3. Database Schema & Models (Laravel Migrations)
Create clean migrations, Eloquent models, relationships, and factories for:
1. `users`: `id`, `name`, `email`, `phone` (nullable), `password`, `role` (`parent`, `admin`), `timezone` (default `Asia/Manila`), timestamps.
2. `workshops`: `id`, `title`, `slug`, `subtitle`, `category`, `description`, `price`, `currency` (default `PHP`), `recording_access_days` (default `90`), `is_featured`, `is_active`, timestamps.
3. `workshop_groups`: `id`, `workshop_id`, `name` (e.g., "Nonconversant Group", "Early Communicators"), `capacity`, timestamps.
4. `workshop_sessions`: `id`, `workshop_id`, `workshop_group_id` (nullable if shared), `session_number`, `title`, `starts_at`, `ends_at`, `join_opens_minutes_before` (default `60`), `meeting_url`, `recording_url`, `recording_available_at`, timestamps.
5. `orders`: `id`, `user_id`, `workshop_id`, `reference_number`, `amount`, `currency`, `payment_method` (`gcash`, `maya`, `card`, `bank_transfer`), `gateway_transaction_id`, `status` (`pending`, `paid`, `failed`, `refunded`), `paid_at`, timestamps.
6. `enrollments`: `id`, `user_id`, `workshop_id`, `order_id`, `workshop_group_id` (nullable), `onboarding_stage` (`1`, `2`, `3`), `screening_submitted_at`, `group_assigned_at`, `recording_expires_at`, timestamps.
7. `screening_questions`: `id`, `workshop_id`, `question_text`, `field_type` (`text`, `textarea`, `select`, `radio`), `options` (JSON, nullable), `is_required`, `sort_order`, timestamps.
8. `screening_responses`: `id`, `enrollment_id`, `answers` (JSON), `admin_notes`, `reviewed_by` (nullable FK to `users`), `reviewed_at`, timestamps.
9. `learning_materials`: `id`, `workshop_id`, `workshop_group_id` (nullable for all groups), `type` (`handout`, `resource_link`, `recording`), `title`, `description`, `file_path` (nullable), `external_url` (nullable), `is_published`, timestamps.
10. `saved_resources`: `id`, `user_id`, `learning_material_id`, timestamps (with unique composite index on `user_id` + `learning_material_id`).
11. `faqs` & `testimonials` (optional CMS tables or config-driven seed data for the public landing page).

---

# 4. Required Features & Routes

## A. Public Landing, E-Commerce & Auth
- **Public Home (`GET /`):** Renders `Welcome.vue` with active workshops, FAQs, Teacher Jacq bio, and contact form submission (`POST /contact`).
- **Auth:** Registration, Login, Logout, Password Reset (role-based redirect: `admin` -> `/admin/dashboard`, `parent` -> `/dashboard`). Support seamless inline account creation during workshop checkout if the user is a guest.
- **Checkout (`GET /workshops/{slug}/checkout`, `POST /checkout`):** Captures buyer details, creates `Order`, integrates payment gateway service + idempotent webhook controller (plus a manual/demo "Simulate/Verify Payment" flow that creates the `Enrollment` in Stage 1).

## B. Parent / Participant Portal (Vue 3 + Inertia)
- **Main Dashboard (`/dashboard`):** Renders the 4-card status summary, Workshop Sessions, and Learning Materials based on `onboarding_stage`.
- **Screening Form Modal/Page:** Dynamically renders `screening_questions`, validates input, saves `screening_responses`, and transitions `onboarding_stage` from `1` to `2`.
- **Protected Session Redirect (`/sessions/{session}/join`):** Server-side check verifying `onboarding_stage === 3`, matching `workshop_group_id`, and current server time within `[starts_at - 60 mins, ends_at]`. Redirects to `meeting_url` or aborts with 403.
- **Protected Material Download (`/materials/{material}/download`):** Streams private files from `storage/app/private` only if user is Stage 3 and authorized for that group (and checks `recording_expires_at` if `type === 'recording'`).
- **Saved Resources / Bookmarks:** Toggle bookmark button on all unlocked handouts, resource links, and available recordings (`POST /resources/{material}/toggle-save`), plus a **Saved Resources** filter/drawer view.

## C. Teacher Jacq Admin Management Portal (`/admin/*`)
Protect all `/admin` routes with an `EnsureUserIsAdmin` middleware and Policies:
1. **Overview Dashboard:** KPI cards (Total Revenue, Active Enrollments, Pending Screening Reviews count, Active Cohorts), stage pipeline breakdown bar, and quick "Action Required" review queue.
2. **Registrations & Screening Review:** Searchable/filterable table of enrollments by Stage (`All`, `Stage 1`, `Stage 2 Under Review`, `Stage 3 Assigned`) and Cohort. Slide-over drawer to inspect screening answers, write internal notes, select a `workshop_group_id`, set recording access days, and click **"Approve & Assign Group"** (transitions to Stage 3 and queues notification email).
3. **Workshops, Cohorts & Live Sessions Manager:** Create/edit workshops (reflected on the public `/` landing page), manage cohorts, set session schedules, update Zoom `meeting_url`, and adjust pre-session join windows.
4. **Learning Materials & Recordings Manager:** Upload private PDFs/handouts, add external resource URLs, publish session recordings, assign visibility to specific cohorts or all groups, and view bookmark counts.
5. **Orders & Payments:** View transaction logs, payment status, and manually verify pending GCash/bank payments to auto-provision Stage 1 enrollments.
6. **Screening Form Builder:** Add, reorder, edit, or toggle required questions for the Stage 1 intake form.

---

# 5. Implementation Standards & Execution Order
- Use **Laravel Form Requests** for all validation and **Laravel Policies** (`EnrollmentPolicy`, `LearningMaterialPolicy`, `WorkshopSessionPolicy`) for authorization.
- Use **Queued Notifications (`ShouldQueue`)** for: Payment Confirmed, Screening Submitted, Group Assigned, and Recording Published.
- Keep Vue components modular (`Navbar.vue`, `WorkshopCard.vue`, `CheckoutModal.vue`, `StatusHeader.vue`, `SessionCard.vue`, `MaterialCard.vue`, `ScreeningModal.vue`, `AdminReviewDrawer.vue`).
- Include a comprehensive `DatabaseSeeder` with:
  - 1 Admin user (`teacherjacq@ourlearningcornerslp.com` / `password`)
  - 3 Parent test accounts demonstrating Stage 1, Stage 2, and Stage 3 (`Nonconversant Group`) respectively
  - Sample workshops, sessions, screening questions, FAQs, and learning materials so both the public site and portals are immediately testable.

**Start by generating:**
1. The complete directory structure and database migrations.
2. Eloquent models, relationships, and the `DatabaseSeeder`.
3. Backend controllers, policies, and routes.
4. The Vue 3 + Inertia pages (`Welcome.vue`, `Parent/Dashboard.vue`, `Admin/Dashboard.vue`) and modular components with clean Tailwind CSS styling.