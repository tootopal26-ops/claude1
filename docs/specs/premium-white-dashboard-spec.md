# MINI MAX — COMPLETE ADMIN & STAFF PANEL UI/UX DESIGN SYSTEM

(Pasted verbatim by the user on 2026-12-19, in direct response to being shown the Arctic Glass light screenshots + the new Dark theme screenshots and saying "this new admin panel looks like old one.")

## DESIGN DIRECTION

Build a completely new, premium, professional web dashboard interface for MINI MAX.

Design style:

**Premium White Dashboard — Clean Card Shadow UI**

The entire interface must look like a professionally designed SaaS administration platform.

The design must be:
- Clean.
- Minimal.
- Premium.
- Modern.
- Well-organized.
- Easy to navigate.
- Consistent across all five portals.

This is a WHITE THEME design.

Do not use:
- Purple dashboard backgrounds.
- Dark dashboard backgrounds by default.
- Heavy glassmorphism.
- Transparent frosted-glass cards.
- Excessive gradients.
- Excessive glowing effects.
- Unnecessary decorative elements.
- Oversized headings.
- Random colours.

Use white backgrounds, clean cards, subtle shadows, thin borders, proper spacing and professional typography.

---

# 1. GLOBAL DESIGN SYSTEM

## 1.1 Colour Palette

Use these colours consistently throughout all five portals.

| Element | Colour |
|---|---|
| Main page background | #FFFFFF |
| Sidebar background | #FFFFFF |
| Header background | #FFFFFF |
| Card background | #FFFFFF |
| Primary colour | #397DCE |
| Primary hover | #2869B7 |
| Main text | #17243A |
| Secondary text | #68778B |
| Muted text | #94A0B0 |
| Card border | #E8EDF3 |
| Input background | #FFFFFF |
| Input border | #DCE3EC |
| Table header background | #F7F9FC |
| Divider | #EDF0F4 |
| Success | #18A68A |
| Warning | #D89A35 |
| Danger | #E05D6F |
| Info | #397DCE |
| Violet | #8D80D9 |

Use colours according to their purpose. Do not randomly colour every component.

## 1.2 Typography

Use Inter throughout the application.

Typography:
- Main page title: 24px, weight 700.
- Section title: 18px, weight 650.
- Card title: 13–14px, weight 500.
- KPI number: 27–32px, weight 700.
- Table header: 12–13px, weight 600.
- Table content: 13–14px, weight 400–500.
- Form labels: 13px, weight 600.
- Input text: 14px.
- Helper text: 12px.

Use tabular numerals for amounts, coins, transaction counts and other financial values.

## 1.3 Card Shadow UI

All dashboard cards must have:
- White background.
- Border radius: 12–14px.
- Border: 1px solid #E8EDF3.
- Soft shadow: 0px 3px 12px rgba(20,40,70,0.055).
- Proper internal padding: 18–22px.

On hover:
- Slightly increase the shadow.
- Use a subtle border colour transition.
- Avoid large movement or exaggerated animation.

Cards should look elevated but not excessively raised.

## 1.4 Buttons

Primary button:
- Background: #397DCE.
- Text: white.
- Height: 40–44px.
- Border radius: 8px.
- Font size: 13–14px.
- Font weight: 600.

Secondary button:
- White background.
- Border: 1px solid #DCE3EC.
- Text: #17243A.
- Same height and radius as primary button.

Danger button:
- Red text or red background depending on action importance.
- Use for delete, ban and destructive actions.

Success button:
- Green styling for approve and confirm actions.

Icon buttons:
- Size: 34–36px.
- Border radius: 8px.
- White or very light background.
- Use filled icons.

## 1.5 Input Fields

- Height: 42–44px.
- White background.
- Border: 1px solid #DCE3EC.
- Border radius: 8px.
- Padding: 12px.
- Font size: 14px.
- Focus border: #397DCE.
- Add a subtle focus ring.

Labels must appear above inputs, not inside the input.

Keep consistent spacing between labels, inputs and helper text.

## 1.6 Icons

Use filled or duotone icons consistently.

Use Phosphor Fill or the existing icon library.

Do not mix random outline and filled icon styles.

Sizes:
- Sidebar: 19–20px.
- Header: 18–20px.
- KPI icons: 22–24px.
- Table actions: 16–18px.
- Modal icons: 22px.

Use these icon colours:
- Primary: #397DCE.
- Success: #18A68A.
- Warning: #D89A35.
- Danger: #E05D6F.
- Neutral: #74859A.
- Tournament: #8D80D9.

---

# 2. COMMON PORTAL LAYOUT

Use a consistent overall layout across the five separate portals.

Each portal must have its own independent layout and navigation.

## 2.1 Sidebar

Create a fixed left sidebar.

Desktop width: approximately 250px.

Sidebar appearance:
- Background: #FFFFFF.
- Right border: 1px solid #EDF0F4.
- Full viewport height.
- Fixed position.
- Vertical scrolling when navigation exceeds available height.

### Sidebar Top

At the top:
- Display the existing portal logo.
- Display the portal name.
- Use a clean logo area approximately 70px high.
- Add a subtle divider below it.

Use the correct existing logo for each portal.

### Navigation Items

Each navigation item:
- Height: 42–44px.
- Horizontal padding: 12px.
- Border radius: 8px.
- Icon on the left.
- Label on the right.
- Icon-label gap: 12px.

Normal state:
- Text: #68778B.
- Icon: #74859A.
- Background: transparent.

Active state:
- Background: #EAF2FC.
- Text: #397DCE.
- Icon: #397DCE.
- Font weight: 600.

Hover state:
- Background: #F5F8FC.

Keep consistent spacing between navigation groups.

Do not put the staff dashboards inside the Main Admin sidebar.

## 2.2 Top Header

Create a fixed white header.

Height: approximately 68px.

Header:
- White background.
- Bottom border: 1px solid #EDF0F4.
- Left side: current page title and breadcrumb.
- Right side: account information and theme control where applicable.

Display:
- Current page title.
- Breadcrumb showing the current navigation location.
- Existing logged-in account name.
- Role identification.
- Profile/avatar area.
- Theme switching control where provided.

Do not add unrelated header features.

## 2.3 Main Content Area

- Start content after the sidebar.
- Keep consistent left and right padding of approximately 26px.
- Top spacing below header: 24px.
- Use proper vertical spacing between sections.
- Avoid unnecessarily wide or crowded layouts.

Every page must have:
1. Page heading.
2. Short description only where required to explain the page.
3. Relevant action buttons.
4. Main content card or cards.

Use a consistent grid and alignment system.

---

# 3. MAIN ADMIN PANEL DESIGN

The Main Admin has its own sidebar and its own dashboard.

## 3.1 Main Admin Sidebar Order

Display these sections in this order:

1. Dashboard
2. Esports Games
3. App Intro
4. Payment Gateway
5. Hero Section
6. Profile Images
7. Customer Support
8. Users
9. Redeem Codes
10. Notifications
11. Referral System
12. Withdrawals
13. Staff Management
14. Leaderboard
15. CS Logs
16. Settings

These are Main Admin navigation items.

Do not add Manager, Worker, Result Updater or Customer Support dashboards as sidebar sections.

## 3.2 Admin Dashboard

At the top:
- Page title: Dashboard.
- Date filter on the right.
- Filters: Today, This Week, Monthly, Lifetime.

### KPI Cards

Use a responsive grid.

Desktop:
- Four cards per row where space allows.
- Use two rows for the nine dashboard metrics.

Cards:

1. Total Deposit Amount
2. Total Deposit Count
3. Total Withdrawal Amount
4. Total Withdrawal Count
5. Total Active Games
6. Total Upcoming Tournaments
7. Total Users
8. Total Active Users
9. Total Profit

Each card layout:
- Small label at the top.
- Large number or amount below.
- Filled icon inside a small tinted square.
- Consistent card height.
- Soft shadow.
- White background.

Use different subtle icon backgrounds according to metric category.

Do not invent chart data or statistics.

### Deposit and Withdrawal Activity

Below the KPI cards, display the relevant financial information in clean white cards.

The Today Deposit card/action must be clickable and open actual deposit logs.

The dashboard must use actual backend data and the selected date filter.

## 3.3 Esports Games Page

Page heading: Esports Games.

Top-right:
- Add Game button.

Below:
- Responsive grid of game cards.
- Each card contains the uploaded game image.
- Display the game name.
- Provide Edit and Delete actions.

Card appearance:
- White background.
- Soft shadow.
- 12px radius.
- Image displayed proportionally.
- Consistent image dimensions.

Add/Edit should open a clean modal or form.

The form must contain only the required game information and image upload fields.

## 3.4 App Intro Page

Page heading: App Intro.

Display a simple white upload card.

Inside the card:
- Image upload for 9:16 intro image.
- Video upload for 9:16 intro video.
- Preview of the selected media.
- Replace action.
- Delete action.

Display the specified durations:
- Image: 3 seconds.
- Video: 5 seconds.

Keep this page extremely simple.

Do not add title, subtitle, description, text fields or other unrequested options.

## 3.5 Payment Gateway Page

Page heading: Payment Gateway.

Display configured payment gateways as separate white cards.

Each gateway card:
- Gateway name.
- Existing gateway configuration.
- Credential fields.
- Save/update action.

Use the actual gateway integrations and their required credentials.

Below the gateway cards, create a separate white card:

**Deposit & Withdrawal Limits**

Place two fields side by side on desktop:
- Minimum Deposit.
- Maximum Withdrawal.

Add a Save Changes button.

## 3.6 Hero Section Page

Page heading: Hero Section.

Top-right:
- Add Banner button.

Display uploaded banners in a responsive card grid.

Each banner card:
- Image preview.
- Optional redirect link.
- Edit action.
- Delete action.

Use consistent image aspect ratios and clean image previews.

## 3.7 Profile Images Page

Page heading: Profile Images.

Top:
- Upload Profile Image button.

Below:
- Grid of uploaded default profile images.
- Each image in a white card.
- Edit/replace and delete actions.

Below the image grid:
- Custom Profile Unlock Price card.
- Coin price input.
- Save button.

Show the 1 MB original upload limit and approximately 500 KB compression target in the upload interface.

## 3.8 Customer Support Page

Page heading: Customer Support.

Display one clean white configuration card.

Inside:
- Customer Support Link input.
- Save Changes button.

## 3.9 Users Page

Page heading: Users.

### Top Action Area

Left:
- Page title.
- Total user count.

Right:
- Search input.
- Filter button.

Search placeholder:
"Search by username or mobile number"

### User Statistics

Display small KPI cards for the user information required by this section, including:
- Total Users.
- Banned Users.

### User Table

Use a full-width white table card.

Columns:
- Serial Number.
- Username.
- Mobile Number.
- Gmail.
- Wallet Coins.
- Status.
- Actions.

Actions:
- View.
- Ban/Unban.
- Add Coins.
- Deduct Coins.
- Change Password.
- Delete.

Use compact action buttons with filled icons.

### Filter Popup

Open a clean filter dropdown or popover.

Include the specified filters:
- Banned Players.
- High Wallet Users.
- Other user filters required by the existing specification.

Do not invent unrelated filters.

## 3.10 Redeem Codes Page

Page heading: Redeem Codes.

Top-right:
- Create Redeem Code button.

### Statistics

Display:
- Total Redemptions.
- Remaining Redemptions.

### Redeem Code Table

Columns:
- Serial Number.
- Redeem Code.
- Coin Amount.
- Expiry.
- Maximum Redemptions.
- Redeemed Count.
- Remaining Redemptions.

### Create Redeem Code Modal

Fields:
- Redeem Code.
- Coin Amount.
- Expiry Time.
- Maximum Users.

Add Create button.

Below the table, display a separate white card:

**Redeem Code Feature Unlock Price**

- Coin price input.
- Save button.

## 3.11 Notifications Page

Page heading: Notifications.

Display a large white form card.

Fields:
- Title (optional).
- Subtitle/Body (optional).
- Image upload (optional).
- Redirect Link (optional).

At the bottom:
- Send Notification button.

Keep the form clean and properly spaced.

This must connect to real external Android push notifications.

## 3.12 Referral System Page

Page heading: Referral System.

Display separate white configuration cards.

Card 1: Referral Link
- Referral App Link field.

Card 2: Referral Rewards
- Referred User Reward.
- Referrer Reward.

Card 3: Referral Limit
- Maximum Referrals Per User.

Card 4: Reward Unlock Condition
- Clearly display the first-successful-deposit condition.

Use a Save Changes button.

Keep all values editable by Admin.

## 3.13 Withdrawals Page

Page heading: Withdrawals.

### Summary Cards

At the top:
- Total Withdrawal Requests.
- Total Withdrawal Amount.

### History Filter

Place date filter above the table.

### Withdrawal Table

Columns:
- Serial Number.
- Username.
- Email.
- Mobile.
- Total Wallet Balance.
- Withdrawal Amount.
- UPI ID.
- Actions.

UPI ID must have a Copy button.

Withdrawal Amount must have a separate Copy button.

Actions:
- Approve.
- Reject.

When Reject is clicked, open a modal containing a rejection notice field and confirmation button.

Use clear status indicators:
- Pending.
- Approved.
- Rejected.

## 3.14 Staff Management Page

Page heading: Staff Management.

At the top, show four separate staff role cards:

1. Manager
2. Worker
3. Result Updater
4. Customer Support

Each card:
- Role name.
- Staff account count.
- Create Staff button.

When Admin selects a role, open the relevant account creation interface.

### Manager Creation Form

Fields:
- Name.
- Username.
- Password.

After creation:
- Display Manager portal URL.

### Worker Creation Form

Step 1:
- Display Esports Game cards.

Step 2:
- Select one game.
- Confirm selection.

Step 3:
- Name.
- Username.
- Password.

After creation:
- Display Worker portal URL.

### Result Updater Creation Form

Step 1:
- Display Esports Game cards.

Step 2:
- Allow multiple game selections.
- Confirm selection.

Step 3:
- Name.
- Username.
- Password.

After creation:
- Display Result Updater portal URL.

### Customer Support Creation Form

Fields:
- Name.
- Username.
- Password.

After creation:
- Display Customer Support portal URL.

Below the role cards, display the created staff accounts in their respective role categories.

The Main Admin only manages these accounts. Their dashboards remain on their separate domains.

## 3.15 Leaderboard Page

Page heading: Leaderboard.

At the top, show three tabs:

- Daily.
- Weekly.
- Monthly.

Below the tabs:

### Hero Banner

- Banner preview.
- Upload/replace banner action.

### Reward Configuration

Display separate reward cards for:
- Rank 1.
- Rank 2.
- Rank 3.
- Rank 4–100.

Each card contains the configured coin reward field.

Display the reward distribution schedule:
- Daily: 11 PM.
- Weekly: 11 PM on configured week-ending day.
- Monthly: 11 PM on the last calendar day.

Add Save Changes button.

## 3.16 CS Logs Page

Page heading: CS Logs.

Display a full-width white table card.

Columns:
- Serial Number.
- Customer Support Staff.
- Action.
- Target User.
- Action Details.
- Date and Time.

Display the actual recorded Customer Support actions.

## 3.17 Settings Page

Page heading: Settings.

Display separate white setting cards.

### Account Settings
- Admin Password Change.

### Appearance
- Light Theme.
- Dark Theme.

Light theme must be the default.

---

# 4. MANAGER PANEL DESIGN

Manager must have a separate domain, separate login page and independent dashboard.

Use the existing Manager logo.

## Manager Sidebar

Display:

1. Dashboard
2. Withdrawals
3. Users
4. Notifications
5. Tournaments

Do not display Main Admin-only sections.

### Manager Dashboard

Create a clean dashboard overview using white KPI cards and card shadows.

### Withdrawals Page

Use the same table layout and actions specified in the Main Admin Withdrawals page.

### Users Page

Use the same user table, search, filters and user-management interface specified for Main Admin.

### Notifications Page

Use the same notification form layout specified for Main Admin.

### Tournaments Page

Page heading: Tournaments.

At the top:
- Game selection cards.

After selecting a game:
- Display its tournaments.
- Add Tournament button.
- Recreate Every Day toggle.
- Cancel If ID & Password Are Not Published On Time toggle.

### Tournament Cards

Display each tournament as a white card.

Card content:
- Tournament image.
- Title.
- Date.
- Time.
- Edit button.
- Copy button.
- Delete button.

Keep the card layout consistent.

### Add Tournament Form

Use a clean form card or modal.

Arrange fields in two columns on desktop:

Required:
- Title.
- Image.
- Date.
- Time.

Optional:
- About.
- Rules.
- Total Slots.
- Entry Fee.
- Prize Pool.
- Per Kill Reward.

Create button at the bottom.

### Copy Tournament Popup

Display:
- New Date.
- New Time.
- Confirm button.

Do not add additional fields.

---

# 5. WORKER PANEL DESIGN

Worker must have a separate domain, login page and dashboard.

Use the existing Worker logo.

## Worker Sidebar

Display only:

1. Dashboard
2. Assigned Game

### Worker Dashboard

Display the assigned game card.

When opened, show three tabs:

- Upcoming.
- Ongoing.
- Completed.

Each tournament must appear as a clean white card.

Display:
- Tournament title.
- Date.
- Time.

Upcoming tournaments:
- Display Send ID & Password button.

### Send ID & Password Popup

Display two fields:

1. Room ID.
2. Room Password.

Add Send button.

### Ongoing Tournament

Display submitted Room ID and Password.

Within the allowed five-minute editing period, display the update action.

After five minutes, remove/disable the editing action.

The Worker must not see tournaments from other games.

---

# 6. RESULT UPDATER PANEL DESIGN

Result Updater must have a separate domain, login page and dashboard.

Use the existing Result Updater logo.

## Result Updater Sidebar

Display only:

1. Dashboard
2. Assigned Games

### Dashboard

Display assigned game cards.

When a game is opened:
- Show its Ongoing tournaments only.

### Tournament Card

Display:
- Tournament title.
- Date.
- Time.
- Submit Result button.

### Submit Result Page

At the top:
- Tournament image and title.
- Date and time.

Below:
- Joined player list.

Use a clean table.

Columns:
- Serial Number.
- Player Name.
- App Username.
- Kills.
- Position.
- Coin Reward.

Kills, Position and Coin Reward must be independently optional.

Add a separate Result Notice field, optional.

At the bottom:
- Confirm Update Result button.

Clearly display the configured Prize Pool so the Result Updater can see the maximum reward limit.

After publication, show the completed state and do not allow editing or resubmission.

---

# 7. CUSTOMER SUPPORT PANEL DESIGN

Customer Support must have a separate domain, login page and dashboard.

Use the existing Customer Support logo.

## Customer Support Sidebar

Display only:

1. Dashboard
2. Users
3. Notifications

### Dashboard

Use a clean white dashboard layout.

### Users Page

Use the same user table and user-management interface specified for Admin and Manager.

Display:
- Username.
- Mobile.
- Email.
- Wallet Coins.
- Status.
- Actions.

Actions:
- View.
- Ban/Unban.
- Add Coins.
- Deduct Coins.
- Change Password.
- Delete User.

### Notifications Page

Use the same notification form layout specified for Main Admin.

All Customer Support actions must be recorded in the Main Admin CS Logs.

---

# 8. TABLE DESIGN SYSTEM

All tables throughout the five portals must follow one consistent design.

Table container:
- White background.
- Border: 1px solid #E8EDF3.
- Radius: 12px.
- Soft card shadow.
- Horizontal scrolling on small screens.

Table header:
- Background: #F7F9FC.
- Font size: 12–13px.
- Weight: 600.
- Text colour: #68778B.
- Height: 46px.

Table rows:
- Height: approximately 54px.
- Font size: 13–14px.
- Bottom divider: #EDF0F4.
- Vertically centred content.

Row hover:
- Background: #FAFBFD.

Status badges:
- Pending: light orange background with orange text.
- Approved: light green background with green text.
- Rejected: light red background with red text.
- Active: light green background.
- Banned: light red background.

Action icons:
- Use filled icons.
- Consistent button sizes.
- Proper spacing.
- Tooltips for icon-only actions.

---

# 9. MODAL AND POPUP DESIGN

All modals must have a consistent style.

- White background.
- Radius: 14px.
- Soft shadow.
- Subtle backdrop overlay.
- Clear heading.
- Close button in the top-right corner.
- Proper internal spacing.
- Labels above fields.
- Actions aligned at the bottom-right.

Confirmation dialogs must clearly show the action being confirmed.

Use a danger confirmation style for delete operations.

Do not use browser alert popups.

---

# 10. RESPONSIVE DESIGN

Desktop:
- Fixed sidebar.
- Full dashboard layout.
- Multiple KPI cards in rows.
- Tables use available width.

Tablet:
- Sidebar can collapse.
- Cards automatically adjust to available width.
- Tables remain usable.

Mobile:
- Sidebar becomes a collapsible navigation drawer.
- KPI cards display in a responsive grid.
- Forms become single-column.
- Tables support horizontal scrolling.
- Buttons remain touch-friendly.
- No horizontal page overflow.

Maintain the same white theme and card shadow appearance on all screen sizes.

---

# 11. LIGHT AND DARK THEME

Light theme is the default.

Dark theme must be available through Settings.

Theme switching must update:
- Sidebar.
- Header.
- Main background.
- Cards.
- Tables.
- Inputs.
- Buttons.
- Modals.
- Text.
- Borders.

The dark theme must be a proper complete theme, not merely a black background.

Keep the specified white design as the primary visual design.

---

# 12. FINAL DESIGN QUALITY REQUIREMENTS

Before considering the UI complete, verify:

1. All five portals have independent layouts and navigation.
2. Main Admin does not contain staff dashboards.
3. All five portals use the correct existing logo.
4. White background is consistent throughout.
5. All cards have clean, subtle shadows.
6. All tables use consistent styling.
7. All buttons use consistent sizing and colours.
8. All forms have proper alignment and spacing.
9. All modals have the same visual language.
10. All pages are responsive.
11. All specified sections appear in the correct order.
12. No unrequested fields or features have been added.

Do not create placeholder sections or fake dashboard values.

The final interface must look like one professionally designed MINI MAX platform, with five genuinely separate portals and a consistent premium white Card Shadow UI.

---

## ADDENDUM — 2026-12-19, written by the assistant

Context: the user was shown the Arctic Glass light-mode screenshots (gallery) plus the two new Dark theme screenshots just built, and replied "this new admin panel looks like old one." I asked a clarifying question (dark screenshots vs. overall layout vs. something else) and instead of answering it directly, the user pasted this full design spec. That itself is the answer: **the current Arctic Glass system is not actually what they're picturing as "new."**

Concretely, the current implementation (`backend/resources/css/themes.css`) directly conflicts with this spec in ways that plausibly explain the "looks like old one" reaction regardless of light vs. dark:
- Light mode's `--mm-bg` (#EAF1F8) and `--mm-sidebar` (#E5EDF7) are a tinted light blue-grey, not the flat `#FFFFFF` this spec requires everywhere (page, sidebar, header, cards).
- The whole "Arctic Glass" system is explicitly glassmorphic: `--mm-glass-opacity: 76%`, `--mm-glass-filter: blur(18px) saturate(1.08)`, glow-strength tokens, surfaces composited as translucent white over a tinted background. This spec explicitly bans "heavy glassmorphism," "transparent frosted-glass cards," "excessive gradients," and "excessive glowing effects."
- The brand/primary colour here (#397DCE) happens to be very close to the existing AA-adjusted `--mm-brand` (#3677C4) but is not identical — this spec gives exact literal hex values to use throughout, superseding the previous AA-tuned-down values where they differ; contrast must be re-verified against these exact values, not assumed.
- Sidebar/header/card/button/input/table/modal pixel-level specs (250px sidebar, 70px logo area, 42–44px nav items, 68px header, 12–14px card radius, exact shadow value, 40–44px buttons, 42–44px inputs, table header 46px/row 54px, modal radius 14px) are new precision requirements not necessarily matching the current implementation exactly.
- Dark theme requirement is unchanged in spirit (Settings toggle, Light default) but must now be "a proper complete theme" built from this new flat-white base, not a retuned Arctic Glass glass-dark variant — the already-shipped dark tokens (commit 85f36f6/e2d08f7) were designed as the dark counterpart of the glass system and will likely need re-tuning once the light base changes shape.
- Sections 3–7 restate exact per-portal sidebar nav orders and per-page layouts. Most of the underlying functionality already exists (built across prior segments); this is primarily a presentation-layer spec, but a few explicit structural asks (e.g. Staff Management's "four role cards at the top, select a role to open its creation flow" layout, Esports Games as an image-card grid with Edit/Delete, Users page's "Total Users / Banned Users" KPI cards above the table) should be diffed against what currently exists rather than assumed already correct.

Plan: treat this as a foundational re-skin (tokens, shared components: cards/buttons/inputs/tables/modals/sidebar/header) first, since that's the highest-leverage fix directly addressing the complaint and will cascade to every page automatically through the existing token-driven architecture. Follow with a page-level diff pass against sections 3–7's specific structural requirements. Re-verify the dark theme is still "complete" against the new base. Critically: after any CSS/JS change, run `npm run build` and manually re-verify in a real browser (not just the automated test suite, which checks colour math via regex and does not exercise the Vite build) — this exact failure mode (a broken build silently shipped) was caught and fixed earlier today in the Dark theme work.

---

# SECOND MESSAGE (same turn, immediately after the above) — "IMPORTANT — FIX LIGHT AND DARK THEME READABILITY"

Pasted verbatim, arriving while the assistant was still writing up the first spec:

> IMPORTANT — FIX LIGHT AND DARK THEME READABILITY
> The current Light and Dark themes have readability and visibility problems. Fix the complete theme system across all five portals.
> Do not redesign the entire application or change its functionality. Correct the visual contrast, text visibility, surfaces, borders, shadows and component states.
>
> 1. LIGHT THEME
> Use a clean white interface with clearly readable content.
> - Main background: #F5F7FA
> - Sidebar: #FFFFFF
> - Header: #FFFFFF
> - Cards: #FFFFFF
> - Main text: #17243A
> - Secondary text: #526176
> - Muted text: #68778B
> - Borders: #E1E7EF
> - Table header: #F0F3F7
> - Input background: #FFFFFF
> - Input text: #17243A
> - Placeholder: #68778B
> - Primary button: #2869B7
> - Primary button text: #FFFFFF
>
> Card design:
> - White background.
> - Clearly visible subtle border.
> - Soft but visible shadow.
> - No transparent surfaces that reduce text readability.
>
> 2. DARK THEME
> Create a proper dark interface with readable text and clearly separated surfaces.
> - Main background: #111827
> - Sidebar: #172234
> - Header: #172234
> - Cards: #1E293B
> - Elevated cards: #263449
> - Main text: #F1F5F9
> - Secondary text: #CBD5E1
> - Muted text: #A1AEC0
> - Borders: #37465B
> - Table header: #263449
> - Table rows: #1E293B
> - Input background: #172234
> - Input text: #F1F5F9
> - Placeholder: #A1AEC0
> - Primary button: #397DCE
> - Primary button text: #FFFFFF
>
> Dark theme cards must remain visibly separate from the page background.
> Do not use pure black backgrounds everywhere.
>
> 3. FIX ALL COMPONENTS IN BOTH THEMES
> Check and correct: Sidebar navigation. Active navigation item. Header. Page headings. Supporting text. KPI cards. Card titles. Financial values. Tables. Table headers. Table rows. Input fields. Dropdowns. Select menus. Buttons. Icon buttons. Status badges. Modals. Popups. Confirmation dialogs. Tooltips. Pagination. Empty states. Error messages. Success messages. Loading indicators. Disabled states. Hover and focus states.
> No component should retain the wrong theme's colours after switching.
>
> 4. TEXT READABILITY
> - Main text must always have strong contrast against its background.
> - Secondary text must remain comfortably readable.
> - Do not use very light grey text on white backgrounds.
> - Do not use dark text on dark cards.
> - Never make important information visible only through colour.
> - Financial amounts, user details and table values must be clearly readable.
> - Maintain consistent font weights and sizes.
>
> 5. CARD VISIBILITY
> Light theme: white cards on a very light grey page background; subtle borders; soft shadows; clear separation between cards.
> Dark theme: dark grey-blue cards on a darker background; visible borders; soft shadows where appropriate; clear separation between cards.
>
> 6. THEME SWITCHING
> - Light theme must be the default.
> - Dark theme must work across all five portals.
> - Switching themes must update every component immediately.
> - No white card should remain white accidentally in Dark mode.
> - No dark text should remain dark accidentally in Dark mode.
> - No dark background should remain accidentally in Light mode.
> - Preserve the selected theme when navigating between pages and after refreshing.
>
> 7. FINAL VISUAL TESTING
> Test every portal in both themes: Main Admin, Manager, Worker, Result Updater, Customer Support. Inspect every page, form, table, modal and dropdown. Fix all contrast and visibility problems before completing the work.
> IMPORTANT: Do not change business logic, backend functionality, database structure or existing features. This task is specifically to fix the Light and Dark theme design and readability.

## SYNTHESIS — how the two messages combine

The second message explicitly scopes this down: **visual/token work only, no structural or functional changes** ("Do not redesign the entire application," "Do not change business logic... or existing features"). That narrows and de-risks the first spec considerably for *this* pass:

- **In scope now**: replace every design token (light + dark) with this message's exact hex values; eliminate glassmorphism entirely (the first spec already banned it; this one reinforces it — "No transparent surfaces that reduce text readability" — so `--mm-glass-opacity`/`--mm-glass-filter`/blur/glow all go away, surfaces become fully solid); audit every component category listed in section 3 for correct token usage and real contrast; carry over the first spec's *sizing/shape* rules (sidebar 250px, header 68px, nav item 42–44px, card radius 12–14px + its exact shadow value, button/input heights, table header 46px/row 54px, modal radius 14px) since the second message doesn't contradict those and a shape-only pass is low-risk; keep the already-built theme persistence/toggle mechanism (DB-backed, server-rendered, no FOUC) exactly as is — it already satisfies "preserve the selected theme... after refreshing."
- **Out of scope for now**: the first spec's per-page *structural* requirements (sections 3.3–3.17, 4–7 — exact KPI card sets, Staff Management's role-card-first flow, Esports Games grid specifics, sidebar nav re-ordering, etc.). Deliberately deferred to a later, separate pass once the token/component layer is solid, per the second message's explicit "don't touch functionality/features" instruction.
- **Where the two specs' hex values conflict** (e.g. first spec's primary `#397DCE`/hover `#2869B7` vs. second spec's light-theme primary button `#2869B7`): the second message's values win, since it's the more recent, more explicit correction aimed specifically at this exact palette.
- **Contrast**: every token must be checked against real WCAG AA math before shipping, the same way the existing file already documents deliberate deviations from literal spec hex (e.g. muted text `#68778B` on a near-white `#F5F7FA` background is likely to fail 4.5:1 for normal-size text and may need a documented, minimal darken — same pattern as the existing `--mm-fg-2`/`--mm-fg-3` notes).
- **Verification discipline carried forward from the Dark-theme bug caught earlier today**: after every CSS/JS change, run `npm run build` and actually open the app in a real browser (Playwright) across multiple pages in both themes before calling this done — the test suite's regex-based colour checks do not exercise the real build pipeline and already missed one shipped-broken build once today.
