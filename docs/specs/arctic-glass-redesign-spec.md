# MINI MAX — ARCTIC GLASS

## Complete Admin Panel Redesign & Implementation Specification

Act as a principal UI/UX designer, design systems architect and senior frontend engineer.

Your task is to completely redesign the EXISTING MINI MAX MAIN ADMIN PANEL into an exceptional, production-quality ARCTIC GLASS interface.

This is a complete visual and frontend implementation task, not a concept presentation.

You must inspect the existing codebase, understand the current architecture and implement the redesigned interface directly into the existing project.

Do not create a disconnected demo, static mockup or separate sample dashboard.

Design identity: ARCTIC GLASS — LIQUID GLASS CONTROL CENTER.

Visual inspiration:

* Apple Liquid Glass interface language.
* Premium macOS-inspired surfaces.
* Modern financial analytics dashboards.
* Refined enterprise administration interfaces.
* Sophisticated esports management platforms.

The interface must feel:

* Premium
* Clean
* Futuristic
* Elegant
* Light and spacious
* Highly readable
* Professionally engineered

Use layered translucent surfaces, frosted glass, soft reflections, subtle depth and precise typography.

IMPORTANT:
Do not make the interface look like a generic blue Bootstrap dashboard.
Do not overuse glass blur, gradients, glow, borders or shadows.
Glass effects must be subtle and intentional.
The dashboard must remain highly readable and performant.

Use the following design tokens consistently throughout the entire Admin Panel.

### MAIN LIGHT THEME

* Application background: #EAF1F8
* Secondary background: #F2F6FB
* Sidebar background: #E5EDF7
* Main glass surface: rgba(255,255,255,0.76)
* Elevated glass surface: rgba(255,255,255,0.90)
* Solid surface: #FFFFFF
* Primary accent: #397DCE
* Primary accent hover: #2869B7
* Secondary accent: #70A9E8
* Deep text: #15243A
* Secondary text: #65758A
* Muted text: #8B9BAF
* Border: rgba(124,151,183,0.22)
* Divider: #DCE5EF
* Input background: rgba(255,255,255,0.82)

### SEMANTIC COLOURS

* Success: #18A68A
* Success background: #E3F6F0
* Danger: #E05D6F
* Danger background: #FCE9ED
* Warning: #D89A35
* Warning background: #FFF4DF
* Information: #397DCE
* Information background: #E6F0FC
* Neutral: #74859A
* Neutral background: #EDF1F6

### CHART COLOURS

* Blue: #397DCE
* Cyan: #35B8CF
* Emerald: #18A68A
* Amber: #E6B75C
* Violet: #8D80D9
* Rose: #E27C91

Use semantic colours consistently.
Do not use random colours for the same status across different pages.

### DARK GLASS VARIANT

If the existing project already supports dark mode, create a matching dark variant:

* Background: #101927
* Sidebar: #131F30
* Main glass surface: rgba(31,47,66,0.78)
* Elevated surface: #24364A
* Primary accent: #70A9E8
* Main text: #F1F6FC
* Secondary text: #A9B9CC
* Border: rgba(173,198,225,0.16)

Do not make dark mode mandatory if the current project does not support theme switching.

Use:

* Inter as the main UI font.
* SF Pro-style typography where available through appropriate existing fonts.
* Use Inter as the reliable fallback.
* Use tabular numerals for financial values.

### Typography sizes

* Main page heading: 26–30px, weight 700.
* Section headings: 17–20px, weight 650.
* Card metric: 27–34px, weight 700.
* Body: 14px.
* Table body: 13–14px.
* Input labels: 13px, weight 600.
* Helper text: 12px.
* Sidebar navigation: 13–14px, weight 550.
* Breadcrumbs: 12px.

Maintain consistent line height and spacing.

### Icon system

Every icon throughout the entire Admin Panel must follow one consistent, premium, filled-icon visual language.

DO NOT use random outline icons mixed with filled icons.
DO NOT use emojis as interface icons.
DO NOT use text characters or Unicode symbols as substitutes.

ICON STYLE:
Use premium filled or duotone icons.

Preferred icon sources:

* Lucide icons with carefully designed filled SVG variants.
* Phosphor Fill icons.
* Existing project icon library if it supports proper filled icons.

Choose one consistent icon family wherever possible.
If the existing library does not offer filled versions, create custom SVG icons with filled geometry.

All icons must have:

* Consistent visual weight.
* Consistent corner treatment.
* Correct alignment.
* Carefully controlled fill colours.
* Consistent sizing.
* Proper hover and active states.

ICON COLOUR RULES:

Use these colours:

1. Navigation icons: #65758A
2. Active navigation icons: #397DCE
3. Primary action icons: #397DCE
4. Success icons: #18A68A
5. Warning icons: #D89A35
6. Danger icons: #E05D6F
7. Financial icons: #18A68A or #397DCE
8. Tournament icons: #8D80D9
9. Notification icons: #D89A35
10. Neutral action icons: #74859A

Filled icon backgrounds should use matching pale tints.

Example:

* Blue icon: #397DCE on #E6F0FC.
* Green icon: #18A68A on #E3F6F0.
* Orange icon: #D89A35 on #FFF4DF.
* Red icon: #E05D6F on #FCE9ED.
* Violet icon: #8D80D9 on #F0EDFC.

ICON SIZES:

* Sidebar icons: 20px.
* Header icons: 19–20px.
* Dashboard KPI icons: 21–24px.
* Table action icons: 16–18px.
* Modal icons: 22–26px.
* Empty state icons: 44–56px.
* Small inline icons: 14–16px.

ICON CONTAINERS:

Dashboard KPI icons:

* 44px × 44px.
* 12px corner radius.
* Pale tinted background.
* Icon centered both vertically and horizontally.

Table action buttons:

* 32px × 32px.
* 8px radius.
* Transparent background normally.
* Subtle tinted background on hover.

Sidebar icons:

* 20px × 20px.
* Positioned 18px from the left content edge.
* 12px gap between icon and label.
* Icon and label must share the same vertical center.

HEADER ICONS:

* Search: search icon.
* Notifications: bell icon.
* Profile: user-circle icon.
* Sidebar toggle: panel-left icon.
* Theme switch, if available: sun/moon icon.

REQUIRED SIDEBAR ICON MAPPING:

OVERVIEW

* Dashboard: filled LayoutDashboard.

MANAGEMENT

* Esports Games: filled Gamepad2.
* Tournaments: filled Trophy.
* Users: filled Users.
* Withdrawals: filled Wallet.
* Redeem Codes: filled Ticket.
* Leaderboard: filled ChartNoAxesCombined.

FINANCIAL

* Deposits: filled CircleArrowDown.
* Withdrawal History: filled ReceiptText.
* Financial Analytics: filled ChartNoAxesCombined.

COMMUNICATION

* Notifications: filled Bell.
* Referrals: filled UserRoundPlus.
* Customer Support: filled Headset.

SYSTEM

* Staff Management: filled ShieldUser.
* App Intro: filled Smartphone.
* Hero Banners: filled Images.
* Profile Images: filled Image.
* Payment Gateway: filled CreditCard.
* Settings: filled Settings.

Use the closest correct filled icon from the selected library. If an exact filled variant is unavailable, create a custom filled SVG equivalent.
Do not silently substitute an unrelated icon.
All icon buttons must include accessible labels or tooltips.

### Application layout

Build a polished application layout.

DESKTOP:

* Fixed sidebar: 248px wide.
* Header: 68px high.
* Main content: flexible width.
* Main content padding: 28px–32px.
* Page content maximum width: 1600px.

SIDEBAR:

Create a translucent light-glass sidebar.

Features:

* MINI MAX logo and wordmark.
* Small ADMIN CONTROL subtitle.
* Navigation grouped into logical sections.
* Filled icons.
* Selected page indicator.
* Collapsible navigation.
* Tooltips when collapsed.
* User profile section at bottom.
* Smooth hover states.

Active navigation:

* Background: rgba(57,125,206,0.10).
* Text: #2869B7.
* Icon: #397DCE.
* A narrow 3px blue indicator along the left edge.
* Rounded 10px container.

Inactive navigation:

* Text: #65758A.
* Icon: #74859A.
* Transparent background.
* Soft hover surface.

TOP HEADER:

Include:

* Sidebar toggle.
* Breadcrumbs.
* Search.
* Notification bell.
* Current date.
* Admin profile dropdown.

Search should be functional if an existing global search API exists.

HEADER POSITIONING:

* Sidebar toggle on the far left.
* Breadcrumb immediately after it.
* Search aligned to the right.
* Notification and profile at the far right.

Use subtle backdrop blur and a thin bottom border.

### Dashboard

Create a polished executive dashboard.

PAGE HEADER:
Title: Dashboard
Subtitle: "Monitor your platform, finances and tournament operations."

Include:

* Date filter.
* Refresh button.
* Optional export button if supported by existing functionality.

DATE FILTERS:

* Today
* Yesterday
* This Week
* This Month
* Last Month
* This Year
* Lifetime
* Custom Date Range

Use Asia/Kolkata timezone for reporting boundaries.

KPI CARDS:

Create these eight cards:

1. Total Users
2. Total Active Users
3. Total Deposit Amount
4. Total Withdrawal Amount
5. Total Profit
6. Total Referrals
7. Today's Deposits
8. Today's Withdrawals

Each card must include:

* Filled icon in a tinted 44px icon container.
* Label.
* Main value.
* Period comparison only when real comparison data exists.
* Optional small trend indicator.
* Appropriate semantic colour.
* Clickable navigation to the relevant detailed page.

CARD ICON MAPPING:

* Total Users: Users, blue.
* Active Users: Activity, green.
* Total Deposit Amount: Wallet, teal.
* Total Withdrawal Amount: WalletCards, amber.
* Total Profit: ChartNoAxesCombined, blue.
* Total Referrals: UserRoundPlus, violet.
* Today's Deposits: CircleArrowDown, teal.
* Today's Withdrawals: CircleArrowUp, amber.

Use a responsive four-column desktop grid, two-column tablet grid and one-column or two-column mobile grid depending on available width.

Cards should be approximately 150–175px tall, not excessively large.

FINANCIAL ACCURACY:

Total Profit must NOT be calculated as deposits minus withdrawals.

Correct formula:

Net Profit = Actual Tournament Earnings + Other Verified Platform Revenue − Actual Business Expenses.

Tournament Earnings = Entry Fees Collected − Tournament Prizes Paid − Entry Fee Refunds.

Only include completed and financially settled tournaments.

Do not count:

* User deposits as revenue.
* Wallet transfers as revenue.
* Redeem credits as revenue.
* Referral coins as revenue.
* Withdrawals as business expenses automatically.

If expense data is incomplete, show profit as provisional/incomplete rather than inventing costs.

Provide a detailed profit breakdown page.

CHARTS:

Create:

1. Deposit and Withdrawal Trends.
2. Tournament Revenue.
3. Prize Distribution.
4. Net Profit.
5. User Registrations.
6. Referral Performance.

Chart styling:

* White translucent glass surface.
* Fine grid lines.
* Rounded tooltips.
* Smooth curves.
* Restrained gradients.
* Clear legends.
* Responsive sizing.
* Date-aware filtering.

Use actual backend data, never fake chart data in production.

RECENT TRANSACTIONS:

Columns:

* User
* Transaction ID
* Type
* Amount
* Gateway
* Date
* Status
* Action

Use compact professional table styling.

### Redesign every existing Admin section with the same Arctic Glass design system

Do not omit any module.

**A. ESPORTS GAMES**

* Game card grid.
* Game artwork.
* Game name.
* Status.
* Tournament count.
* Add Game button.
* Edit.
* Replace image.
* Activate/deactivate.
* Delete confirmation.

Deleting a game must not destroy existing tournament and financial history.

**B. APP INTRO**

* Image upload.
* Video upload.
* Preview.
* Enable/disable.
* Display duration controls.
* Validation and optimization.
* Clear upload status.

**C. PAYMENT GATEWAY**

* Existing supported gateway cards.
* Gateway-specific settings.
* Masked credentials.
* Enable/disable.
* Sandbox/live mode where supported.
* Test configuration if the existing integration supports it.
* Secure credential handling.
* Minimum deposit and maximum withdrawal settings.

Never invent a gateway API or pretend a test succeeded.

**D. HERO BANNERS**

* Image preview.
* Upload.
* Edit.
* Delete.
* Reorder.
* Enable/disable.
* Optional redirect URL.

**E. PROFILE IMAGES**

* Default profile image gallery.
* Upload.
* Preview.
* Delete.
* Active/inactive state.
* Profile unlock coin cost.
* Maximum upload size and validation.

**F. CUSTOMER SUPPORT LINK**

* URL configuration.
* Enable/disable.
* Preview.
* Save and validation.

**G. USERS**

Create a professional user-management table.

Columns:

* User avatar.
* Username.
* User ID.
* Mobile.
* Email.
* Registration date.
* Deposit Wallet.
* Withdrawal Wallet.
* Account status.
* Actions.

Features:

* Search.
* Filters.
* Pagination.
* User details drawer.
* Transaction history.
* Ban/unban.
* Add coins.
* Deduct coins.
* Reset password.
* Safe delete/soft delete.
* Referral details.

Every manual balance operation must require an amount and reason and create an immutable audit record.

**H. REDEEM CODES**

* Create custom code.
* Generate code.
* Coin amount.
* Expiry date.
* Maximum redemptions.
* Usage count.
* Remaining capacity.
* Active/inactive status.
* Redemption history.
* App unlock coin cost.

**I. NOTIFICATIONS**

* Title.
* Body.
* Optional image.
* Redirect URL.
* Category.
* Send action.
* Preview.
* Delivery status.
* Provider response history.
* Invalid token handling.

Support actual Android push notifications through the existing provider integration.
Do not report successful delivery merely because a provider accepted the request.

**J. REFERRALS**

Show:

* Total registrations.
* Successful referrals.
* Pending first deposits.
* Locked rewards.
* Unlocked rewards.
* Coins distributed.

Support existing referral configuration.
Rewards must unlock only after the referred user's first verified successful deposit.
Prevent self-referrals and duplicate rewards.

**K. WITHDRAWALS**

Create a polished financial request management interface.

Columns:

* User.
* User ID.
* Mobile.
* Withdrawal Wallet balance.
* Requested amount.
* UPI details.
* Request date.
* Status.
* Actions.

Features:

* Copy UPI.
* Copy amount.
* Approve/reject.
* Rejection reason.
* Payout reference.
* History.
* Filters.
* Summary metrics.

Approval must not be treated as proof that money was paid.
Rejected requests must restore reserved funds correctly and only once.

**L. STAFF MANAGEMENT**

* Create staff.
* Name.
* Username.
* Password.
* Role.
* Assigned game where relevant.
* Login URL.
* Active/inactive status.
* Reset password.
* Revoke access.
* Edit/delete safely.

Supported roles:

* Manager.
* Worker.
* Result Updater.
* Customer Support.

Admin manages staff accounts here. Do not merge their dashboards into the Main Admin Panel.

**M. LEADERBOARD**

* Daily.
* Weekly.
* Monthly.
* Banner upload.
* Rank rewards.
* Rank 1–3 configuration.
* Rank 4–100 configuration.
* Reward distribution history.
* Snapshot history.

**N. SETTINGS**

* Admin profile.
* Change password.
* General settings.
* Session controls.
* Logout.

**O. DEPOSIT HISTORY**

Columns:

* Username.
* User ID.
* Mobile.
* Amount.
* Gateway.
* Gateway transaction ID.
* Payment reference.
* Status.
* Request time.
* Success time.

Only verified successful gateway transactions count as successful deposits.
Deduplicate by transaction ID.

**P. WITHDRAWAL HISTORY**

Columns:

* User.
* User ID.
* Amount.
* UPI.
* Payout reference.
* Status.
* Request time.
* Payment time.

Only actually paid withdrawals count as completed payouts.

**Q. FINANCIAL ANALYTICS**

Include:

* Deposit analytics.
* Withdrawal analytics.
* Tournament earnings.
* Prize money.
* Refunds.
* Other verified revenue.
* Business expenses.
* Net profit.
* Reconciliation.

Preserve the selected date filter when navigating between linked financial pages.

### Component specification

GLASS CARDS:

* Border radius: 16px.
* Background: rgba(255,255,255,0.76).
* Border: 1px solid rgba(124,151,183,0.22).
* Backdrop blur: 16–22px where appropriate.
* Shadow: soft, low-opacity.
* Padding: 20–24px.

BUTTONS:

Primary:

* Blue #397DCE background.
* White text.
* Filled icon.
* 10px radius.
* Height 40–44px.

Secondary:

* White translucent surface.
* Dark text.
* Neutral border.

Success:

* Green tinted background.

Danger:

* Muted red background.

Ghost:

* Transparent background.
* Subtle hover fill.

INPUTS:

* Height: 42–46px.
* 10px radius.
* White translucent background.
* Thin neutral border.
* Clear focus ring.
* Label above input.
* Helper/error text underneath.

TABLES:

* Header background: #F3F6FA.
* Header text: #65758A.
* Row background: transparent or lightly translucent.
* Row hover: rgba(57,125,206,0.045).
* Subtle dividers.
* Compact action icons.
* Proper empty/loading states.
* Sticky header where appropriate.

STATUS BADGES:

* Success: green tinted.
* Pending: amber tinted.
* Rejected: red tinted.
* Cancelled: neutral or red tinted.
* Ongoing: blue tinted.
* Completed: green tinted.

Use consistent badge sizes and typography.

MODALS:

* Frosted surface.
* Strong readable contrast.
* 18px radius.
* Soft shadow.
* Clear title and description.
* Footer actions.
* Accessible keyboard behavior.

DROPDOWNS:

* White glass surface.
* 12px radius.
* Soft shadow.
* Correct stacking and positioning.
* Smooth opening and closing.

### Responsive behavior

DESKTOP:

* Fixed sidebar.
* Full dashboard grid.
* Full tables.
* Multi-column forms.

TABLET:

* Collapsible sidebar.
* Two-column dashboard.
* Responsive chart sizing.
* Adaptive table layout.

MOBILE:

* Slide-out navigation drawer.
* Responsive page headers.
* Compact KPI cards.
* Stacked forms.
* Usable table scrolling or card-based mobile presentation.
* Touch targets at least 44px where practical.
* No accidental horizontal overflow.
* Proper text contrast.
* Keyboard navigation.
* Focus indicators.
* Accessible icon buttons.
* Reduced-motion support.
* Avoid unnecessary backdrop filters.
* Avoid expensive animations.
* Use optimized images.
* Lazy-load large image content.
* Prevent layout shifts.
* Avoid excessive component re-renders.

### Pre-implementation inspection

Before implementation, inspect the actual repository.

Identify:

* Existing frontend framework.
* Existing routes.
* Components.
* Authentication.
* API endpoints.
* Database structure.
* Existing payment integration.
* Wallet logic.
* Tournament logic.
* Notification provider.
* Existing icon library.
* CSS framework and design tokens.
* Build and deployment setup.

Do not assume a particular framework without checking.

IMPORTANT RULES:

* Do not rewrite the backend.
* Do not change authentication.
* Do not change staff permissions.
* Do not modify financial calculations.
* Do not alter wallet accounting.
* Do not break deposits or withdrawals.
* Do not remove tournament records.
* Do not remove historical transactions.
* Do not replace real data with hardcoded demo data.
* Do not create fake charts.
* Do not create disconnected sample pages.
* Do not remove existing features to simplify the interface.
* Do not introduce new unsupported payment integrations.

Reuse existing working APIs and business logic.

This task is primarily a complete UI/UX redesign.

### PHASE 1 — CODEBASE AUDIT

Inspect the existing application.

List:

* Existing routes.
* Existing components.
* Current sidebar structure.
* Existing modules.
* Current design tokens.
* Existing API connections.
* Existing build errors, if any.

### PHASE 2 — DESIGN SYSTEM

Implement:

* Arctic Glass colour tokens.
* Typography.
* Filled icon system.
* Icon colour mapping.
* Spacing scale.
* Border radius system.
* Glass surfaces.
* Buttons.
* Inputs.
* Tables.
* Modals.
* Badges.

### PHASE 3 — APPLICATION SHELL

Redesign:

* Sidebar.
* Header.
* Breadcrumbs.
* Profile menu.
* Search.
* Notifications.
* Responsive drawer.

### PHASE 4 — DASHBOARD

Implement:

* Eight KPI cards.
* Date filters.
* Financial charts.
* Recent transactions.
* Activity section.
* Real backend bindings.

### PHASE 5 — ALL ADMIN MODULES

Redesign all existing sections listed in this specification.

### PHASE 6 — RESPONSIVE AND INTERACTION TESTING

Verify every page at desktop, tablet and mobile sizes.

### PHASE 7 — VALIDATION

Run:

* Existing project tests.
* Type checks.
* Linting.
* Production build.
* Route checks.
* Console error checks.

Fix errors introduced by your changes.

### Definition of done

The task is complete only when:

1. The existing Main Admin Panel is redesigned.
2. All existing Admin routes remain functional.
3. Every sidebar icon uses the consistent filled visual system.
4. Every icon has correct size, position, colour and interaction.
5. Every page follows the Arctic Glass design system.
6. All KPI cards use real data.
7. All financial calculations remain correct.
8. All tables, forms and modals work.
9. Responsive layouts work.
10. Authentication and permissions remain unchanged.
11. No fake production data is introduced.
12. No existing feature is accidentally removed.
13. Production build succeeds or any pre-existing failure is clearly documented.

Do not stop after creating the dashboard homepage.
Do not only provide a plan.
Actually implement the complete redesign in the existing project, verify it, and provide a summary of changed files, completed modules and any remaining issues.

---

# MINI MAX — COMPLETE APP & ADMIN SYSTEM REBUILD

*(Re-sent by the user in the same message as the Arctic Glass spec above, immediately after asking "whats wrong with you how many times i told you this is a new different admin panel delete old admin panel make this new one." This is the user's own functional architecture spec — five separate staff portals, wallet rules, staff management, leaderboard scheduling, etc. It is reproduced verbatim below exactly as re-sent.)*

You are a Senior Full-Stack Developer, Software Architect and UI/UX Designer.

Your task is to rebuild the MINI MAX application management system according to the exact requirements below.

IMPORTANT: Follow the requirements exactly. Do not invent additional features, sections, workflows, settings or functionality that are not specified in this document.

This is an implementation task, not a design-only task.

First inspect the existing project, understand its frontend, backend, database, authentication and existing integrations. Then implement the complete system using the existing working architecture wherever possible.

## PART 1 — FIVE COMPLETELY SEPARATE PANELS

There must be five independent panels, each with its own domain, login page, authentication and dashboard.

1. Main Admin Panel
2. Manager Panel
3. Worker Panel
4. Result Updater Panel
5. Customer Support Panel

CRITICAL REQUIREMENT:
These five panels must be completely separate.
Do NOT create Manager, Worker, Result Updater or Customer Support dashboards inside the Main Admin Panel.
Do NOT place staff dashboards inside the Admin Panel's Staff Management section.

Each panel must have:

* Its own separate domain/hostname.
* Its own login page.
* Its own username and password login.
* Its own dashboard.
* Its own navigation and sections.
* Access restricted to its assigned role.

The Main Admin Panel must only create and manage staff accounts.
When Admin creates a staff account, generate/display that staff member's respective panel login URL.
Admin can create multiple accounts for every staff role.
If Admin changes a staff member's password, that staff member must immediately be logged out of their panel and must log in again using the new password.
Changing one staff member's password must not affect other staff accounts.

## PART 2 — MAIN ADMIN PANEL

### 1. Login Page

Create a separate Main Admin login page.

Login using:

* Admin username.
* Admin password.

After successful login, open the Main Admin Dashboard.

### 2. Dashboard

Create the following dashboard cards:

* Total Deposit Amount.
* Total Deposit Count.
* Total Withdrawal Amount.
* Total Withdrawal Count.
* Total Active Games.
* Total Upcoming Tournaments.

Add a date filter:

* Today.
* This Week.
* Monthly.

All figures must come from the actual application data.

### 3. Esports Games

Create an Esports Games management section.

Admin must be able to:

* Upload esports game images.
* Add game cards.
* Edit existing game cards.
* Replace uploaded images.
* Delete game cards.

These game cards must be available for the relevant tournament management workflows.

### 4. App Intro

Create an App Intro management section.

Admin must be able to upload:

* An image displayed when the app opens for approximately 3 seconds.
* A video displayed when the app opens for approximately 5 seconds.

Allow Admin to upload and change these assets.
The mobile application must display the configured intro asset when opened.

### 5. Payment Gateway

Create a Payment Gateway configuration section.

Use the payment gateway codes/integrations already supplied in the existing project.

Requirements:

* Allow multiple payment gateways.
* Provide the correct credential fields for each implemented gateway.
* Allow Admin to enter and save gateway credentials.
* Allow Admin to configure multiple gateways for future use.
* Keep the credential interface properly organized.

Below the gateway configuration, provide:

* Minimum Deposit Amount.
* Maximum Withdrawal Amount.

These settings must be applied to the actual application deposit and withdrawal workflows.

Do not invent new gateway integrations. Use the gateway codes already provided.

### 6. Hero Section

Create a Hero Section management page for the mobile application's carousel.

Admin must be able to:

* Upload carousel images.
* Add banners.
* Edit banners.
* Delete banners.
* Add an optional redirect link to each banner.

The mobile app must display the banners uploaded through this section.

### 7. Profile Images

Create a Profile Images management section.

When a new user registers:

* Randomly select one image from the default profile images uploaded by Admin.
* Automatically assign that image to the new user's profile.

Admin must be able to:

* Upload default profile images.
* Manage the uploaded images.
* Set how many coins a user must spend to unlock a custom profile image.

Custom profile image workflow:

* User can choose a photo from mobile storage.
* User must unlock custom profile image functionality using coins.
* Maximum original image upload size: 1 MB.
* Implement image compression.
* Compress the uploaded image to approximately 500 KB or less wherever image quality permits.
* Validate uploaded images on the server.

Do not deduct coins more than once for a single unlock.

### 8. Customer Support Link

Create a Customer Support Link section.

Admin can enter and save the customer support URL.
This link must appear in the mobile app's customer support section.

### 9. Users

Create a complete Users management section.

Display the user list with:

* Username.
* Mobile Number.
* Gmail/Email.
* Wallet Coins.

Admin must be able to:

* Ban user.
* Unban user.
* Add coins.
* Deduct coins.
* Change user password.
* Delete user.

Add a search field at the top.

Search users using:

* Mobile Number.
* Username.

Add user filters, including:

* Banned Players.
* High Wallet Users.
* Other useful user filters specified for the user-management workflow.

Display the total number of banned users.
Provide a filter interface that clearly shows the number of users matching the selected filter.
All coin additions and deductions must update the actual wallet balance.

### 10. Redeem Codes

Create a Redeem Code management section.

Admin must be able to:

* Create redeem codes.
* Enter the coin amount for each code.
* Set expiration time.
* Set the maximum number of users who can redeem a code.
* View how many users have redeemed the code.
* View remaining redemption capacity.
* Configure how many coins a user must spend to unlock the redeem code feature inside the app.

Coins received from redeem codes must be credited to the user's Deposit Wallet.
Enforce expiry and maximum redemption limits.

### 11. Notifications

Create a notification sending dashboard.

Admin must be able to send real external mobile push notifications.

Notification fields:

* Optional title.
* Optional subtitle/body.
* Optional image.
* Optional redirect link.

These must be actual Android push notifications, similar to notifications received from WhatsApp.

IMPORTANT:
Do not implement this as only an in-app notification.
The notification must be sent through the actual push notification system already used or configured in the project.

### 12. Referral System

Create a Referral management section.

Admin must be able to configure:

* Referral app link.
* Registration reward for the user entering the referral code.
* Referral reward for the user sharing the code.
* Maximum referral limit per user.

Both rewards must be credited to the Deposit Wallet.

IMPORTANT REFERRAL REWARD CONDITION:
Referral rewards must remain locked until the referred user makes their first successful deposit.

Example workflow:

1. User A shares a referral code.
2. User B registers using User A's referral code.
3. Both users receive their configured referral rewards in locked status.
4. User B makes their first successful deposit.
5. User B's referral reward becomes usable.
6. User A's referral reward also becomes usable.

Neither user can spend these referral rewards before User B completes the first successful deposit.
The system must unlock both rewards only once.

### 13. Withdrawals

Create a complete Withdrawal management section.

Each withdrawal request must display:

* Username.
* Gmail/Email.
* Mobile Number.
* Total Wallet Balance.
* Withdrawal Amount.
* UPI ID.
* Copy UPI button.
* Copy Withdrawal Amount button.
* Approve button.
* Reject button.

When rejecting a withdrawal:

* Provide a notice/reason explaining why the withdrawal was rejected.
* Save the rejection reason.

At the top, display:

* Total Withdrawal Requests.
* Total Withdrawal Amount.
* Other withdrawal request counts needed to show the total requests received.

Add a History section.

Admin must be able to filter withdrawal history by date and see:

* Which users received withdrawals.
* Which requests were rejected.
* Which requests were approved.
* Relevant withdrawal amounts.

Use actual withdrawal records and statuses.

## PART 3 — STAFF MANAGEMENT

Create a Staff Management section in the Main Admin Panel.

This section must only be used to create and manage staff accounts.
It must NOT contain staff dashboards.

There are exactly four staff roles:

1. Manager.
2. Worker.
3. Result Updater.
4. Customer Support.

Admin must be able to create multiple accounts for every role.

Each staff account must have:

* Name.
* Username.
* Password.
* Assigned role.
* Its respective panel login URL.

When Admin creates an account, display the correct separate domain URL for that role.

## PART 4 — MANAGER PANEL

Manager must have a completely separate domain, login page and dashboard.
Manager logs in using the username and password created by Admin.

Manager Panel contains the following sections:

### 1. Dashboard

Show the relevant management overview.

### 2. Withdrawals

Manager can view withdrawal requests and perform the same withdrawal management actions available to Admin.

This includes:

* Viewing user details.
* Viewing UPI ID.
* Copying UPI.
* Copying withdrawal amount.
* Approving withdrawals.
* Rejecting withdrawals.
* Writing rejection notices.
* Viewing withdrawal history.

### 3. Users

Manager must have a Users section with the same user-management functionality available to Admin.

Manager can:

* Search users.
* View users.
* Ban/unban users.
* Add coins.
* Deduct coins.
* Change passwords.
* Delete users.
* View the available user information and filters.

### 4. Notifications

Manager must have a notification section.
Manager can send actual external push notifications using the same notification functionality available in the Main Admin Panel.

### 5. Tournaments

Create a Tournaments section.

When Manager opens this section:

* Display all esports game cards.
* Manager clicks a game card.
* Show tournaments belonging to that game.
* Display an Add Tournament button.

**Add Tournament**

Provide the following fields:

Required:

* Tournament Title.
* Tournament Image.
* Date.
* Time.

Optional:

* About.
* Rules.
* Total Slots.
* Entry Fee.
* Prize Pool.
* Per Kill Reward.

Provide a Create button.

After creation, the tournament must appear in the appropriate tournament list and mobile application.

**Tournament Actions**

For each tournament provide:

* Edit.
* Delete.
* Copy.

**Copy Tournament**

When Manager clicks Copy:

* Open a popup requesting a new date.
* Request a new time.
* Manager selects the date and time.
* Manager confirms.

Create a completely new tournament by copying the existing tournament configuration.

The copied tournament must have:

* A new tournament ID.
* The selected new date and time.
* The same applicable tournament configuration.

Do not copy:

* Old Room ID.
* Old Password.
* Old participants.
* Old results.
* Old financial records.

**Tournament Automation Toggles**

Add two separate toggles for each esports game.

TOGGLE 1: RECREATE EVERY DAY

When enabled:

* Recreate eligible tournaments of that game every day at 1:00 AM.
* Create fresh tournaments for the next day.
* Use the previous tournament configuration.
* Generate fresh tournament records.
* Do not copy old Room ID or Password.
* Do not copy old participants or results.
* Do not create duplicate tournaments.

TOGGLE 2: CANCEL IF ID/PASSWORD NOT ON TIME

When enabled:

* Check the tournament at its scheduled start time.
* If Room ID or Password has not been submitted within 5 minutes after the scheduled start time, automatically cancel the tournament.
* If both Room ID and Password have been submitted within the allowed period, do not cancel it.
* Refund all joined users.
* Refund the exact coins to the same wallet from which their entry fee was originally deducted.
* Move the cancelled tournament into that game's Completed section in the mobile application.
* Show a CANCELLED tag on its card.

Refunds and cancellations must not happen more than once.

## PART 5 — WORKER PANEL

Worker must have a completely separate domain, login page and dashboard.

**Worker Account Creation**

When Admin clicks Create Worker:

1. Display all available esports game cards.
2. Admin selects one game.
3. Admin confirms the selected game.
4. Show fields for: Name, Username, Password.
5. Admin creates the account.
6. Display the new Worker Panel login URL.

Each Worker must be assigned to the selected game.

**Worker Dashboard**

After login, Worker must see only the tournaments of their assigned game.

Create three sections: Upcoming, Ongoing, Completed.

Each tournament must show: Tournament title, Date, Time, Send ID & Password button.

**Send Room ID & Password**

When Worker clicks Send ID & Password:

Display two fields: Room ID, Password.

After filling both fields, Worker clicks Send. Then:

1. Save the Room ID and Password.
2. Send an external push notification to all users who joined that tournament.
3. Notification must contain the Room ID and Password.
4. Move the tournament from Upcoming to Ongoing in the Worker Panel.
5. Move the tournament from Upcoming to Ongoing in the mobile application.
6. Display the tournament in the corresponding game's Ongoing section.
7. Display the tournament in the joined user's Ongoing section below the mobile app's hero section, where the three tournament cards are shown: Ongoing, Upcoming and Completed.

**Five-Minute Credential Editing Rule**

After the first successful Room ID and Password submission:

* Worker can edit/update the credentials during the first 5 minutes.
* If Worker corrects the Room ID or Password during this period, save the updated credentials.
* Send another external push notification to the joined users containing the updated credentials.

After 5 minutes:

* Worker cannot edit the Room ID.
* Worker cannot edit the Password.
* Worker cannot change the submitted credentials.

## PART 6 — RESULT UPDATER PANEL

Result Updater must have a completely separate domain, login page and dashboard.

**Result Updater Account Creation**

When Admin creates a Result Updater account:

1. Display all esports game cards.
2. Allow Admin to select multiple games.
3. Admin confirms the selected games.
4. Enter: Name, Username, Password.
5. Create the account.
6. Display its separate Result Updater login URL.

**Result Updater Dashboard**

When Result Updater logs in:

* Display only the assigned game cards.
* Clicking a game card must display that game's Ongoing tournaments only.

Each tournament must display: Tournament Date, Tournament Time, Submit Result button.

**Submit Result**

When Result Updater clicks Submit Result:

Display the joined players. For every joined player, show: Name entered by the player when joining, Player's application username.

Provide these optional result fields: Kills, Position, Coin Reward.

All three fields must be independently optional.

At the top of the result submission form, provide an optional Notice section.

**Prize Pool Restriction**

IMPORTANT:
The maximum total reward distributed to all joined players must not exceed the Prize Pool configured for that tournament.

Example: If the tournament Prize Pool is 1,000 coins, the total rewards entered for all players cannot exceed 1,000 coins.

Result Updater must not be able to distribute more coins than the tournament's configured Prize Pool.

Per Kill Reward must use the configured tournament rate.

Calculate kill rewards using the configured per-kill amount without accidentally counting the same reward twice.

Validate the complete result before publication.

**Confirm Update Result**

Add a Confirm Update Result button. When clicked:

1. Save the tournament result.
2. Credit the appropriate player rewards to their Withdrawal Wallet.
3. Mark the tournament as Completed.
4. Move the tournament into the game's Completed section in the mobile application.
5. Make the completed tournament result visible to other application users.
6. Send notifications to the joined players.

**Result Editing Restriction**

Once Result Updater successfully publishes a result:

* Result Updater must not be able to edit that result.
* Result Updater must not be able to submit the same result again.

## PART 7 — COMPLETED TOURNAMENT DISPLAY IN MOBILE APP

All users must be able to view completed tournaments, including users who did not join them.

Inside each game's Completed section, show tournament cards.

Each card must display: Tournament Image, Tournament Title, Prize Pool, Per Kill Reward.

When a user clicks a completed tournament card, open its result details.

At the top: Tournament Image.

Below: Result Notice, if one was submitted.

Then show a result table with: Player Name, Kills, Position, Reward.

Only players who joined that tournament should appear in the result table.

## PART 8 — CUSTOMER SUPPORT PANEL

Customer Support must have a completely separate domain, login page and dashboard.

**Customer Support Account Creation**

Admin creates a Customer Support account using: Name, Username, Password.

Admin can create multiple Customer Support accounts.

Display the separate Customer Support Panel login URL.

**Customer Support Dashboard**

Customer Support must see the Users section.

The Users section must provide the same user-management operations available to Admin and Manager:

* View users.
* Search users.
* Ban/unban users.
* Add coins.
* Deduct coins.
* Change user password.
* Delete users.
* View relevant user information.

**CS Logs**

Create a separate CS Logs section inside the Main Admin Panel.

Record all actions performed by Customer Support staff.

Examples: which user was banned, unbanned, received coins, had coins deducted, had their password changed, was deleted, or other user-management actions.

Each log must identify: Staff member, Action performed, Affected user, Action details, Date and time.

Admin must be able to view the Customer Support activity history.

**Customer Support Notifications**

Customer Support Panel must also contain a notification section.

Customer Support can send actual external push notifications using the notification functionality specified for Admin.

## PART 9 — LEADERBOARD SECTION IN MAIN ADMIN

Create a Leaderboard section in the Main Admin Panel.

Provide three leaderboard types: Daily, Weekly, Monthly.

For each leaderboard, Admin must be able to:

* Upload its Hero Banner.
* Configure rewards for Rank 1.
* Configure rewards for Rank 2.
* Configure rewards for Rank 3.
* Configure rewards for Ranks 4–100.

Admin must be able to edit these rewards whenever required.

**Daily Leaderboard**

At 11:00 PM every day: calculate the daily leaderboard, distribute the configured rewards, credit the rewards to the winners' Deposit Wallet.

**Weekly Leaderboard**

Admin must be able to configure the week-ending day. At 11:00 PM on that selected week-ending day: calculate the weekly leaderboard, distribute the configured rewards, credit rewards to winners' Deposit Wallets.

**Monthly Leaderboard**

At 11:00 PM on the last calendar day of each month: calculate the monthly leaderboard, distribute configured rewards, credit rewards to winners' Deposit Wallets.

These schedules must run automatically. Admin must not need to manually change reward settings every day, week or month. All rewards must be distributed only once for each leaderboard period.

## PART 10 — WALLET RULES

Maintain the two wallet types already specified for the application.

**Deposit Wallet**

The following coins must be credited to Deposit Wallet: successful deposits, redeem code rewards, referral rewards, daily/weekly/monthly leaderboard rewards.

Referral rewards remain locked until the referred user's first successful deposit.

**Withdrawal Wallet**

Tournament result rewards must be credited to Withdrawal Wallet. This includes position rewards, other configured tournament rewards, per-kill rewards.

**Tournament Entry Fees and Refunds**

When a player joins a tournament: deduct the configured entry fee from the appropriate wallet according to the existing application's wallet rules, remember the exact source wallet. If the tournament is automatically cancelled, refund the same amount to that exact source wallet.

Never credit tournament result rewards to Deposit Wallet. They must go to Withdrawal Wallet.

## PART 11 — SETTINGS

Create the Settings section in the Main Admin Panel.

Admin must be able to change their own password. After changing the Admin password, use the updated password for subsequent login.

## PART 12 — REMOVE UNREQUESTED OLD FEATURES

The existing application may contain old features such as Ads Management, Tickets, and other old sections and workflows that are not part of the requirements in this document.

Remove these old features from the application UI and workflows when they are not required by the new specification.

Do not leave: old navigation menu items, empty pages, broken links, unused buttons, old feature sections.

Only retain existing infrastructure that is necessary for the newly specified functionality or existing essential application operations.

## PART 13 — DESIGN REQUIREMENT: ARCTIC GLASS LIQUID GLASS

Apply the Arctic Glass Liquid Glass design to:

* Main Admin Login.
* Manager Login.
* Worker Login.
* Result Updater Login.
* Customer Support Login.
* Main Admin Dashboard.
* Manager Dashboard.
* Worker Dashboard.
* Result Updater Dashboard.
* Customer Support Dashboard.
* Every section, form, table, card, modal and button in these panels.

Use the previously specified Arctic Glass design direction (light icy background, white translucent glass surfaces, frosted glass appearance, soft blue accents, clean typography, subtle shadows, thin elegant borders, premium Apple-inspired visual language) and this colour palette:

* Main background: #EAF1F8
* Secondary background: #F2F6FB
* Sidebar background: #E5EDF7
* Main glass surface: rgba(255,255,255,0.76)
* Elevated surface: rgba(255,255,255,0.90)
* Solid surface: #FFFFFF
* Primary accent: #397DCE
* Secondary accent: #70A9E8
* Main text: #15243A
* Secondary text: #65758A
* Muted text: #8B9BAF
* Border: rgba(124,151,183,0.22)
* Success: #18A68A
* Danger: #E05D6F
* Warning: #D89A35
* Violet: #8D80D9

**Icon Design**

Use filled icons throughout all five panels. Do not mix random outline icons and filled icons. Use a consistent filled or duotone icon family.

Icons must have correct colour, size, position, consistent visual style, proper alignment, matching tinted icon backgrounds where appropriate.

Navigation icons must be visually consistent across all panels, for: Dashboard, Esports Games, Tournaments, Users, Deposits, Withdrawals, Wallet, Redeem Codes, Notifications, Referrals, Leaderboard, Staff, Customer Support, Settings, App Intro, Hero Banners, Profile Images, Payment Gateway, Result Submission, Completed Tournaments.

Do not add extra navigation sections beyond the functionality described in this specification.

## PART 14 — STRICT IMPLEMENTATION INSTRUCTIONS

Before writing code:

1. Inspect the entire existing repository.
2. Identify the frontend framework.
3. Identify the backend framework.
4. Identify the database.
5. Identify existing login/authentication systems.
6. Identify existing payment gateway code.
7. Identify existing wallet implementation.
8. Identify existing tournament implementation.
9. Identify existing notification implementation.
10. Identify current mobile app navigation and tournament cards.

Then implement the new system.

Do not assume that a feature exists merely because it is mentioned here. Check the actual code and implement the missing functionality.

Preserve working integrations and existing application data.

Use proper backend authorization so that:

* Manager can access only Manager Panel.
* Worker can access only Worker Panel and their assigned game.
* Result Updater can access only assigned games and permitted result operations.
* Customer Support can access only Customer Support Panel.
* Main Admin has access to Main Admin Panel.

The separation must be enforced by the backend, not just by hiding navigation links.

Use secure password storage and proper session invalidation.

Use backend scheduling for:

* Daily tournament recreation at 1:00 AM.
* Tournament cancellation after the 5-minute credential deadline.
* Daily leaderboard at 11:00 PM.
* Weekly leaderboard at 11:00 PM on the selected week-ending day.
* Monthly leaderboard at 11:00 PM on the last day of the month.

Use Asia/Kolkata time for these schedules.

All automatic actions must be safe against duplicate execution.

Do not change unrelated application functionality.

## FINAL DELIVERY REQUIREMENT

Implement the entire system described above.

Do not stop after creating the Admin Dashboard.
Do not create staff dashboards inside the Main Admin Panel.
Do not skip any of the five separate panels.
Do not invent additional features.

After implementation, verify: all five domains and login routes, all five separate dashboards, staff creation and access, password change logout, all Admin sections, manager tournament management, worker credential submission, five-minute credential editing restriction, automatic tournament cancellation and refunds, result submission and Prize Pool restriction, withdrawal wallet reward credit, customer support logs, leaderboard schedules and Deposit Wallet rewards, mobile app tournament status changes, completed tournament result visibility, external push notifications, removal of old unrequested sections.

Provide a final implementation report listing the sections completed and any functionality that remains incomplete.

The final system must follow this specification exactly.

---

# MINI MAX — ADMIN DASHBOARD FINANCIAL ANALYTICS UPGRADE

*(Also re-sent verbatim in the same message.)*

Upgrade the Main Admin Dashboard with a complete financial analytics system.

Do not create dummy statistics. Every figure must be calculated from actual database transactions and verified payment records.

## 1. DASHBOARD SUMMARY CARDS

Add the following cards: Total Users, Total Active Users, Total Deposit Amount, Total Withdrawal Amount, Total Profit, Total Referrals, Today's Deposits, Today's Withdrawals.

Each card must display both the amount/count and its relevant comparison or additional information.

### Date filter

At the top of the dashboard, add a global date filter: Today, Yesterday, This Week, This Month, Last Month, This Year, Lifetime, Custom Date Range.

All applicable cards, charts and analytics must update according to the selected filter. Use Asia/Kolkata timezone for date boundaries.

## 2. TOTAL PROFIT — CORRECT CALCULATION

Create a dedicated Total Profit calculation using actual business revenue and costs.

Do NOT calculate profit as Total Deposits − Total Withdrawals.

Use this formula: Net Profit = Actual Tournament Earnings + Other Verified Platform Revenue − Actual Business Expenses.

Tournament Earnings = Entry Fees Collected − Tournament Prizes Paid − Entry Fee Refunds.

Use only completed and financially settled tournaments. If entry fees are retained by the platform, count the retained amount as tournament revenue. Do not count cancelled tournament entry fees as revenue.

Other Revenue: include only genuine verified revenue sources (e.g. actual payment gateway fees retained by the platform). Do not count deposits, wallet transfers, referral coins or redeem-code credits as revenue.

Expenses: subtract actual recorded business expenses. Do not automatically treat every user withdrawal as a business expense.

Profit display should show: Total Tournament Revenue, Total Prize Money Paid, Total Refunds, Other Verified Revenue, Total Recorded Expenses, Net Profit.

If expense records or required financial data are missing, clearly show that the profit is incomplete or provisional. Never invent missing costs.

## 3. DEPOSIT ANALYTICS

Create a clickable Total Deposits card showing: Total Deposit Amount, Number of Successful Deposits, Pending Deposits, Failed Deposits, Today's Deposit Amount, Average Deposit Amount.

When Admin clicks the Today's Deposits card, open a dedicated Deposit Logs page automatically filtered to today.

Deposit Logs columns: Serial Number, Username, User ID, Mobile Number, Deposit Amount, Payment Gateway, Gateway Transaction ID, UPI/Payment Reference, Payment Status, Request Date and Time, Successful Payment Date and Time.

Add search by username, mobile number and transaction ID. Add filters for date, gateway and payment status.

**IMPORTANT — PAYMENT GATEWAY VERIFICATION**

Fetch deposit records from the existing backend payment transaction database, which must be synchronized with verified gateway callbacks/webhooks. Where the payment gateway provides a supported transaction history API, use it for reconciliation. Do not assume that a payment exists simply because a user clicked Pay or returned to the app. Only count deposits as successful after backend verification. Prevent duplicate records using unique gateway transaction references. Display pending, failed and successful transactions separately.

## 4. WITHDRAWAL ANALYTICS

Make the Total Withdrawals card clickable, showing: Total Withdrawal Requests, Total Requested Amount, Total Successfully Paid Amount, Pending Amount, Rejected Amount, Number of Successful Payouts.

On clicking Today's Withdrawals, open Withdrawal Logs filtered to today, showing: Username, User ID, Withdrawal Amount, UPI ID, Payout Reference, Withdrawal Status, Request Date, Payment Date.

Only count successfully paid withdrawals as actual completed payouts.

## 5. REFERRAL ANALYTICS

Add a clickable Total Referrals card showing: Total Referral Registrations, Successful Referrals, Pending First Deposits, Unlocked Referral Rewards, Locked Referral Rewards, Total Referral Coins Distributed.

Show referral history with referrer, referred user, registration date, first deposit status and reward status. Referral coin credits must not be counted as platform revenue.

## 6. ACTIVE USERS

Total Users: all registered user accounts, including currently inactive accounts, subject to the project's account deletion policy.

Total Active Users: unique users who performed at least one qualifying activity during the selected period. Define qualifying activity using actual app activity (authenticated app usage, tournament participation or verified transactions). Do not count background API requests or automated bot traffic as active users. Show both figures separately.

## 7. DASHBOARD CLICK ACTIONS

Every summary card should open its corresponding detailed analytics page (e.g. Today's Deposits → Today's Deposit Logs; Total Deposits → Deposit History; Total Withdrawals → Withdrawal History; Total Users → User Management; Total Referrals → Referral Analytics; Total Profit → Profit Breakdown).

Preserve the selected date filter when navigating to the detail page. Provide a Back button to return to the dashboard.

## 8. CHARTS

Add professional charts for: Daily Deposit Trends, Daily Withdrawal Trends, Tournament Revenue, Prize Money Distribution, Net Profit Trends, New User Registrations, Referral Registrations.

Charts must respond to the global date filter.

## 9. FINANCIAL DATA ACCURACY

All analytics must be calculated on the backend using actual database records.

Requirements: use transaction IDs to prevent duplicate counting, use correct transaction statuses, use successful payment timestamps not just request timestamps, handle refunds and reversals, avoid double-counting gateway callbacks, use consistent timezone handling, keep financial records immutable, support pagination and server-side filters, add export functionality for authorized admins.

Create automated tests for all financial calculations.

## 10. FINAL REQUIREMENT

I want a dashboard where I can understand: how much money users deposited, how much money was actually paid out, how much tournament revenue the platform generated, how much prize money was distributed, how much was refunded, how many users registered and remained active, how many referrals happened, what the actual platform profit was.

Do not mix wallet balances, deposits, withdrawals, referral rewards and business revenue. The figures must reconcile with the underlying transaction records.

---

# MINI MAX — COMPLETE LOGIN PAGE DESIGN SPECIFICATION

## Arctic Glass — Premium Liquid Glass UI

*(Sent by the user as a follow-up message immediately after the three documents above, while the assistant was still saving them to this file.)*

Design all five login pages as premium, polished, production-quality interfaces. Every login page must follow the same Arctic Glass design system already specified for the dashboards, while maintaining the identity of its respective portal.

The five portals are:

1. Main Admin Panel
2. Manager Panel
3. Worker Panel
4. Result Updater Panel
5. Customer Support Panel

Do not create one shared login page that changes its title based on the role. Each portal must have its own separate login page and its own existing logo.

### 1. Overall Screen Layout

**Page background**

* Use a full-screen light Arctic Glass background.
* Main background colour: #EAF1F8.
* Add a very subtle blue radial gradient behind the login card.
* Add a few extremely soft, blurred blue-white ambient light areas.
* Keep the background clean and sophisticated.
* Do not use busy patterns, illustrations, photographs or distracting decorations.
* The background should feel spacious and premium.

**Login card positioning**

* Place the login card horizontally and vertically centred on the screen.
* Use a maximum width of approximately 420px.
* Use responsive width: 420px maximum, with appropriate side margins on smaller screens.
* Card padding: approximately 36px on desktop and 24px on mobile.
* Card background: rgba(255,255,255,0.76).
* Use a subtle backdrop blur effect.
* Border: 1px solid rgba(124,151,183,0.22).
* Border radius: 22px.
* Add a soft, diffused shadow. Avoid dark or heavy shadows.
* The card must look like a premium translucent glass surface, not an ordinary flat white box.

### 2. Logo Area

* Display the existing logo belonging to the respective portal at the top of the card.
* Do not generate a new logo.
* Do not replace, recolour, crop, distort or redesign the existing logo.
* Maintain its original aspect ratio.
* Centre-align the logo.
* Keep the logo approximately 68–76px in height, adjusting according to its original proportions.
* Use object-fit: contain.
* Leave approximately 20px spacing below the logo.

### 3. Portal Identity and Heading

Immediately below the logo, display the exact portal name:

* Main Admin: "Main Admin Portal"
* Manager: "Manager Portal"
* Worker: "Worker Portal"
* Result Updater: "Result Updater Portal"
* Customer Support: "Customer Support Portal"

Heading styling:

* Font: Inter.
* Font size: 25–27px.
* Font weight: 700.
* Colour: #15243A.
* Text alignment: centre.
* Letter spacing: slightly tight.

Below the heading, show a short supporting line:

* Main Admin: "Sign in to manage your administration panel."
* Manager: "Sign in to manage your assigned operations."
* Worker: "Sign in to manage your assigned tournaments."
* Result Updater: "Sign in to update tournament results."
* Customer Support: "Sign in to manage customer support."

Supporting text:

* Font size: 13–14px.
* Colour: #65758A.
* Centre aligned.
* Keep approximately 8px between heading and supporting text.
* Leave approximately 30px before the first input.

### 4. Username Input

Label:

* Text: "Username"
* Font size: 13px.
* Font weight: 600.
* Colour: #15243A.
* Left aligned.
* Approximately 8px gap between label and input.

Input design:

* Full width.
* Height: 48–50px.
* Background: rgba(255,255,255,0.82).
* Border: 1px solid rgba(124,151,183,0.28).
* Border radius: 11px.
* Horizontal padding: 14px.
* Font size: 14px.
* Text colour: #15243A.
* Placeholder colour: #8B9BAF.
* Placeholder: "Enter your username".
* Use a suitable filled user icon on the left.
* Icon size: 17–18px.
* Icon colour: #74859A.

Interaction:

* On focus, change border colour to #397DCE.
* Add a subtle blue focus ring.
* Smooth transition between normal and focused states.
* On validation error, show a red border and a small error message below the field.

### 5. Password Input

Label: Text "Password", same typography and spacing as Username.

Input design:

* Full width.
* Height: 48–50px.
* Same background, border, radius and typography as Username.
* Use a filled lock icon on the left.
* Placeholder: "Enter your password".
* Add a password visibility toggle on the right.
* Use filled eye and eye-slash icons.
* Icon size: 18px.
* Password must be masked by default.

Interaction:

* Same focus and error states as Username.
* Password visibility toggle must work.
* Maintain consistent input alignment.

### 6. Login Button

* Full width.
* Height: 49–50px.
* Top margin: 24px.
* Background: #397DCE.
* Hover background: #2869B7.
* Text colour: #FFFFFF.
* Font size: 15px.
* Font weight: 600.
* Border radius: 11px.
* Use a subtle blue shadow.
* Button text: "Sign In".
* Add a suitable filled login/arrow icon on the right, with balanced spacing.

Button interaction:

* Smooth hover transition.
* Slightly darker background on hover.
* Subtle pressed state.
* Disable the button while authentication is processing.
* Show a loading spinner and "Signing in..." during authentication.
* Prevent repeated submissions while the request is processing.
* On successful authentication, redirect to that portal's own dashboard.
* On invalid credentials, show a clear error message without revealing sensitive authentication information.

### 7. Error and Validation Messages

* Place field-specific errors directly below the relevant input.
* Use danger colour #E05D6F.
* Font size: 12px.
* Use a small filled warning icon.
* Keep error messages readable and properly spaced.
* Display general authentication errors in a subtle light-red notification surface inside the card.
* Do not use browser alert popups.

### 8. Bottom Section

* Add a thin, subtle divider below the login button area.
* Below the divider, display a small security-related line: "Secure Staff Access"
* Use a small filled shield-check icon.
* Font size: 12px.
* Text colour: #8B9BAF.
* Centre-align the content.
* Do not add registration links, social login, forgot-password workflows or additional login options unless they already exist in the specified authentication system.

### 9. Responsive Design

**Desktop**: keep the card centred, maximum width 420px, maintain the full logo/heading/inputs/button layout.

**Tablet**: keep the card centred, use a responsive width with sufficient side spacing, preserve the desktop visual hierarchy.

**Mobile**:

* Card width: calc(100% - 32px).
* Maximum width: 420px.
* Card padding: 24px.
* Keep all fields and buttons full width.
* Prevent horizontal scrolling.
* Ensure inputs and buttons are comfortably usable on touchscreens.
* Keep the logo and heading properly centred.

### 10. Animation and Interaction Details

Keep animations subtle and professional.

* On page load, the login card should fade in with a very slight upward movement.
* Duration: approximately 350–450ms.
* Background ambient gradients should remain subtle.
* Inputs should transition smoothly when focused.
* Buttons should have smooth hover and pressed states.
* Avoid excessive floating objects, particles, bouncing elements or distracting animations.
* Respect reduced-motion preferences.

### 11. Consistency Across All Five Portals

All five login pages must use the same card dimensions and layout, the same typography, the same input design, the same button design, the same spacing system, the same background treatment, the same glass effect, the same error and loading states.

Only change: existing portal logo, portal name, supporting description, portal-specific authentication endpoint and redirect destination.

Each portal must authenticate independently through its own existing role-based authentication system.

### 12. Implementation Restrictions

* First inspect the existing project and identify all five login routes, existing logos, authentication endpoints and current design components.
* Reuse the existing logos and authentication logic.
* Do not break or replace the existing backend.
* Do not merge the five portals into one login route.
* Do not introduce new authentication providers.
* Do not add any features that are not specified here.
* Apply the design consistently without changing existing dashboard functionality.
* Ensure all five login pages are fully implemented, responsive and visually consistent.

---

# ADDENDUM — 2026-12-17, assistant's own notes for the next session

This message arrived as one paste containing three documents, immediately preceded by: *"whats wong with you how many times i told you this is a new differnet admin panel dlet old admin panel make this new one"* — sent right after the assistant presented a live preview (screenshots + an Artifact gallery) of the admin panel in its current **dark purple "Command the Arena"** design, built to the previous `admin-panel-rebuild-spec.md`.

Reading all three documents against what already exists in the repo at this point:

1. **"COMPLETE APP & ADMIN SYSTEM REBUILD" (Parts 1–14) is, functionally, the same architecture already implemented** across the prior rebuild documented in `admin-panel-rebuild-spec.md` and its 21 completed tasks: five hostname-bound portals, staff creation/login-URL display/password-invalidation, the 15 (here enumerated slightly differently, ~13-section) Main Admin sections, wallet Deposit/Withdrawal rules with locked referral rewards, tournament Copy/auto-recreate-1AM/auto-cancel-5-minute-refund, Worker's 5-minute credential window, Result Updater's prize-pool-capped one-shot publication, CS activity logs, and leaderboard distribution at 11 PM IST. Nothing here reads as a request to rebuild the architecture again — it reads as the user re-pasting their original brief (possibly from a saved note) for completeness/context alongside the new design ask, not as a signal that Part 1–14's functionality is missing. Treat this as confirmation/context, not a new backlog, unless an audit turns up a genuine functional gap against it.
2. **"ADMIN DASHBOARD FINANCIAL ANALYTICS UPGRADE" is near-verbatim identical to the document already fully implemented** under the prior rebuild's task #18 (8 KPI cards, the exact Net Profit formula, deposit/withdrawal/referral analytics with drill-downs, date-filter-preserving navigation, charts). Treat as confirmation, not new work, unless an audit finds a regression.
3. **"ARCTIC GLASS" is the one genuinely new document here**, and it is a complete visual design-system replacement: light/frosted "liquid glass" aesthetic (background `#EAF1F8`, accent `#397DCE`, etc.) in place of the dark purple palette (`#17111F` / `#6D28D9`) from the previous design spec. Per the user's own words ("delete old admin panel, make this new one"), this is not an additive theme option — it replaces the current single locked palette outright, the same way the previous rebuild replaced the old 8-theme picker with one fixed palette. No dark variant is required unless the project already supports theme switching (it was deliberately made not to, in the prior rebuild) — so this is a light-only redesign.

**What this means for execution**: the real, net-new work is re-skinning the already-complete, already-functional admin panel from the dark purple design system to the Arctic Glass one — colors, typography, the filled-icon system with its exact per-icon-category mapping, layout dimensions (248px sidebar, 68px header), and every component (buttons, inputs, tables, badges, modals, dropdowns) — across every one of the ~32 Main Admin sections and all 5 portals' login pages, while leaving backend logic, auth, wallet accounting, and permissions untouched, exactly as this document's own "IMPORTANT RULES" section demands. A fast confirmation pass against Parts 1–14 and the Financial Analytics doc is worth doing to catch any real regression, but should not turn into redoing work already completed and verified (994 tests passing as of the prior rebuild's final report).
