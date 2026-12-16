# MINI MAX — COMPLETE ADMIN PANEL & SEPARATE STAFF PORTALS REBUILD

## CRITICAL: REBUILD THE ENTIRE PANEL ARCHITECTURE

The current Admin Panel and Staff Panel architecture is incorrect. Staff management has been placed inside the Main Admin Panel instead of creating independent staff portals.

I do NOT want another small UI modification or patch.

I want you to completely rebuild the Admin Panel and all four Staff Panels according to the architecture and specifications below.

**The most important requirement: Every panel must have its own separate domain, login page, authentication session, dashboard, navigation, and role-based permissions.**

Never place Manager, Worker, Result Updater, or Customer Support dashboards inside the Main Admin Panel.

---

# PART 1 — SEPARATE DOMAINS AND LOGIN SYSTEM

Create five completely independent portals.

| Portal | Domain example | Access |
|---|---|---|
| Main Admin | admin.minimax.com | Admin only |
| Manager | manager.minimax.com | Manager only |
| Worker | worker.minimax.com | Worker only |
| Result Updater | results.minimax.com | Result Updater only |
| Customer Support | support.minimax.com | Customer Support only |

These are example subdomains. Adapt them to the actual project domain and deployment configuration.

### Login requirements

Every portal must have its own login page.

- Login using assigned username and password.
- No public staff registration.
- Only the Main Admin can create staff accounts.
- Each staff member receives their own portal URL, username and password.
- Staff must never be redirected to the Main Admin dashboard.
- A Manager must not be able to open the Worker dashboard.
- A Worker must not be able to open the Result Updater dashboard.
- Direct URL access must also be protected by backend authentication and role checks.
- Separate sessions and authorization checks for every portal.
- Changing a staff member's password must immediately invalidate all their existing sessions and force logout.
- Disabling a staff account must immediately revoke access.

### Domain implementation

Configure genuine separate hostnames and route each hostname to its respective portal.

Do not just create different URL paths and call them separate domains.

If DNS, hosting or SSL configuration is required, implement the application-side configuration and provide the exact DNS and deployment steps needed.

Use secure cookies, HTTPS, backend session validation and CSRF protection where applicable.

---

# PART 2 — MAIN ADMIN PANEL

The Main Admin Panel is the master control panel.

Only the main administrator can access it.

Create a premium, professional MINI MAX dashboard using the existing brand identity:

- Dark background: #17111F
- Purple accent: #6D28D9
- Premium esports-style UI.
- Clean sidebar navigation.
- Responsive desktop and mobile layouts.
- Professional tables, cards, charts and filters.
- Consistent typography and spacing.

The Main Admin Panel must contain the following 15 sections.

## SECTION 1 — DASHBOARD

Create the main dashboard with the following statistics:

1. Total Deposit Amount.
2. Total Number of Deposits.
3. Total Withdrawal Amount.
4. Total Number of Withdrawals.
5. Total Active Games.
6. Total Upcoming Tournaments.

Also include useful supporting statistics such as:
- Total Registered Users.
- Total Active Users.
- Total Banned Users.
- Total Completed Tournaments.
- Total Cancelled Tournaments.

### Date filters

Add a filter button with:

- Today
- This Week
- This Month
- Custom Date Range

Every dashboard statistic and chart must update according to the selected period.

Use actual database records. Do not use hardcoded numbers or dummy analytics.

Clearly distinguish deposit and withdrawal cash flow from actual platform profit.

## SECTION 2 — ESPORTS GAMES

Create a complete game management section.

Admin can:

- Upload a new esports game image.
- Add a game name.
- Edit game details.
- Replace game images.
- Delete a game.
- Activate or deactivate a game.

The uploaded game cards must automatically appear in the mobile app.

Before deleting a game, check whether it has existing tournaments. Do not destroy historical tournament records.

## SECTION 3 — APP INTRO

Create an App Intro management section.

When a user opens the mobile app, an intro screen is displayed.

Admin can upload:

- An intro image displayed for approximately 3 seconds.
- An intro video displayed for approximately 5 seconds.

Requirements:

- Image upload.
- Video upload.
- Preview before publishing.
- Replace existing intro media.
- Enable/disable intro.
- Delete uploaded media.
- Validate supported formats and file sizes.
- Optimize uploaded media for mobile loading.

The mobile app must fetch the active intro configuration from the backend.

Do not unnecessarily delay app startup.

## SECTION 4 — PAYMENT GATEWAY

Build a complete Payment Gateway Management section.

The project already contains payment gateway code. Inspect the existing integrations and use the actual supported gateway implementations.

Admin must be able to configure multiple payment gateways.

For every supported gateway, provide:

- Gateway name.
- Required API credentials.
- Merchant ID.
- API Key.
- API Secret.
- Client ID.
- Client Secret.
- Webhook Secret.
- API URL.
- Other gateway-specific fields required by its actual documentation.

Only show fields required by the selected gateway.

### Gateway controls

- Add/configure gateway.
- Edit credentials.
- Mask saved credentials.
- Show/hide password fields.
- Test connection.
- Enable/disable gateway.
- Sandbox/Test Mode.
- Production/Live Mode, where supported.
- View configuration status.
- View last connection test.

Allow multiple gateways to be configured and enabled according to the supported payment architecture.

Never show fake connection success.

### Payment limits

Below the gateway configurations, add:

**Minimum Deposit Amount**

Admin can set the minimum amount a user can deposit.

**Maximum Withdrawal Amount**

Admin can set the maximum amount a user can withdraw per withdrawal request.

Validate these limits on the backend, not just in the app.

### Security

- Encrypt credentials at rest.
- Never expose secrets in frontend API responses.
- Verify payment signatures and webhook events.
- Prevent duplicate payment processing.
- Never mark a transaction successful based only on a client-side response.
- Maintain payment configuration audit logs.

## SECTION 5 — HERO SECTION MANAGEMENT

The mobile app has a carousel-style hero section.

Create a management interface where admin can:

- Upload a new hero banner.
- Add multiple banners.
- Edit banners.
- Replace images.
- Delete banners.
- Change banner order.
- Enable/disable individual banners.
- Add an optional redirect link.

If a redirect link is provided, clicking the banner in the app should open that destination.

If no link is provided, the banner should remain non-clickable.

Changes should reflect in the app without requiring a new app release.

## SECTION 6 — PROFILE IMAGES

Create a Profile Image Management section.

### Default profile images

Admin can upload multiple default profile pictures.

When a new user registers:

- Automatically assign one randomly selected active default profile image.
- Save its reference in the user's profile.
- Do not randomly change the profile picture every time the user opens the app.

### Custom profile pictures

Users can upload their own profile pictures from mobile storage.

Requirements:

- Maximum original upload size: 1 MB.
- Automatically compress the uploaded image.
- Target compressed image size: 500 KB or less whenever technically possible.
- Resize oversized images.
- Validate actual image file type and content.
- Reject unsupported or malicious files.
- Store optimized images.
- Preserve acceptable visual quality.

### Coin-based profile unlock

Admin can configure how many coins a user must spend to unlock a custom profile picture.

The app must use the configured coin cost.

Prevent duplicate deductions if the user taps unlock multiple times.

Use the existing wallet transaction system.

## SECTION 7 — CUSTOMER SUPPORT LINK

Create a simple Customer Support Link section.

Admin can:

- Enter a customer support URL.
- Edit the URL.
- Enable/disable the link.
- Preview the link.

The mobile app should display this link in its Customer Support area.

## SECTION 8 — USERS MANAGEMENT

Create a complete user management section.

### User list

Display:

- User profile image.
- Username.
- Full name, if available.
- Mobile number.
- Gmail/email.
- Registration date.
- Deposit Wallet balance.
- Withdrawal Wallet balance.
- Account status.
- Ban status.

### Search

At the top, provide a search bar supporting:

- Mobile number.
- Username.
- Email address.
- User ID.

### User actions

Admin can:

- View full user details.
- Ban user.
- Unban user.
- Add coins.
- Deduct coins.
- Change/reset password.
- Delete user.
- View transaction history.
- View joined tournaments.
- View referral information.
- View deposit history.
- View withdrawal history.

All coin operations must use secure backend wallet transactions.

Every manual balance adjustment must record:

- Admin ID.
- User ID.
- Amount.
- Previous balance.
- New balance.
- Reason.
- Timestamp.
- Transaction reference.

Do not allow negative balances.

Use safe account deletion/soft deletion where financial history or tournament records must be retained.

### User filters

Add useful filters, including:

- All users.
- Banned users.
- Active users.
- Recently registered users.
- High Deposit Wallet balance.
- High Withdrawal Wallet balance.
- Users with deposits.
- Users without deposits.
- Users with withdrawals.
- High referral count.
- Custom date range.

Show the total number of users matching the selected filter.

Use server-side pagination and search.

## SECTION 9 — REDEEM CODE MANAGEMENT

Create a complete Redeem Code Generator.

Admin must be able to create redeem codes with these fields:

- Redeem Code.
- Coin Amount per User.
- Expiry Date and Time.
- Maximum Number of Users Allowed.
- Optional custom code or automatically generated unique code.
- Coin cost required to unlock the Redeem Code feature in the app.
- Active/Inactive status.

### Redeem code behaviour

For example:

Admin creates a code worth 100 coins.

- A maximum of 50 users can redeem it.
- Each eligible user receives 100 coins.
- The code expires at the configured date/time.
- A user cannot redeem the same code twice.
- Once the maximum redemption count is reached, the code becomes unavailable.

The app's Redeem Code section must use the configured unlock coin cost.

**Important wallet rule:** Redeem code rewards must be credited to the Deposit Wallet.

Prevent duplicate redemption using database-level transaction safety.

Admin can view:

- Total codes created.
- Total successful redemptions.
- Remaining redemption capacity.
- Expired codes.
- Redeemed users.
- Coin amount distributed.

## SECTION 10 — NOTIFICATION DASHBOARD

Build a complete notification sending dashboard.

I want real external Android push notifications, similar to WhatsApp notifications.

This is NOT limited to notifications visible only after opening the app.

### Notification fields

Admin can optionally provide:

- Title.
- Subtitle/body.
- Image.
- Redirect link.
- Notification category.

Admin can send a notification with only a title/body or include any combination of supported optional fields.

### Delivery requirements

- Send through the project's actual push notification provider.
- Support Android background and closed-app notifications.
- Handle foreground notifications appropriately.
- Open the correct screen or link when tapped.
- Handle invalid or expired device tokens.
- Store delivery/provider responses and errors.
- Show actual sending status.

Do not claim a notification was delivered merely because it was accepted by the push provider.

Include a notification history section.

## SECTION 11 — REFERRAL SYSTEM

Create a complete Referral Management section.

Admin can configure:

1. Referral app/share link.
2. Referral registration reward.
3. Referrer reward.
4. Maximum referral limit per user.
5. Enable/disable referral system.

### Referral wallet rules

Both referral rewards must be credited to the Deposit Wallet.

However, referral coins must remain locked until the referred user makes their first successful deposit.

Example:

- User A shares their referral code.
- User B registers using User A's referral code.
- User B receives the configured registration reward.
- User A receives the configured referrer reward.
- Both rewards are credited to their Deposit Wallet as locked referral rewards.
- Neither user can spend these referral coins until User B completes their first successful deposit.
- After User B's first successful deposit, unlock the applicable referral rewards for both users.

Important:

- The first deposit must be genuinely successful and verified by the backend.
- Pending, failed or cancelled deposits do not unlock rewards.
- Enforce the referral limit on the backend.
- Prevent self-referrals.
- Prevent duplicate referral rewards.
- Do not allow users to change referral ownership after registration.
- Maintain a complete referral transaction history.

## SECTION 12 — WITHDRAWAL MANAGEMENT

Create a complete Withdrawal Management dashboard.

### Withdrawal list

Display each request with:

- Serial number.
- Username.
- User ID.
- Gmail.
- Mobile number.
- Total Withdrawal Wallet balance.
- Withdrawal amount.
- UPI ID.
- Request date and time.
- Current status.

Provide a Copy button beside:

- UPI ID.
- Withdrawal amount.

### Summary at the top

Show:

- Total withdrawal requests.
- Pending requests.
- Approved requests.
- Rejected requests.
- Total requested withdrawal amount.
- Total successfully paid amount.

### Actions

Admin can:

- Approve withdrawal.
- Reject withdrawal.
- View request details.
- Copy UPI ID.
- Copy withdrawal amount.

When rejecting a withdrawal, require a rejection notice explaining why it was rejected.

When approving:

- Follow the existing verified payment workflow.
- Never treat approval as proof that money was actually transferred.
- Track actual payout status and payment reference.
- Prevent duplicate payouts.

### Withdrawal history

Add a separate history section with filters:

- Today.
- This week.
- This month.
- Custom date range.
- Pending.
- Approved.
- Paid.
- Rejected.

Admin must be able to see who received payment, who did not, and the amount.

### Wallet safety

Use the existing Withdrawal Wallet and transaction ledger.

A rejected withdrawal must restore the reserved amount correctly.

A successfully paid withdrawal must not be refunded to the wallet.

All operations must be atomic and idempotent.

## SECTION 13 — STAFF MANAGEMENT

This section is ONLY for creating and managing staff accounts.

**Do not put staff dashboards or staff operations inside this section.**

Create four staff categories:

1. Manager.
2. Worker.
3. Result Updater.
4. Customer Support.

Admin can create multiple accounts under every category.

For every staff account:

- Full name.
- Unique username.
- Password.
- Assigned role.
- Active/Inactive status.
- Salary configuration, where applicable.
- Dedicated portal domain/link.

After creating an account, show:

- Staff name.
- Assigned role.
- Login URL.
- Username.

Provide a secure way for admin to set/reset passwords.

Changing a password must immediately log out that staff member from all active sessions.

Admin can edit, disable, reactivate or delete staff accounts.

All permissions must be enforced by the backend.

## SECTION 14 — LEADERBOARD MANAGEMENT

Create a complete Leaderboard Management section.

Support three leaderboard periods:

- Daily.
- Weekly.
- Monthly.

### Leaderboard banners

Admin can upload and manage a separate hero/banner image for each leaderboard period.

### Rewards configuration

Admin can configure rewards for ranks:

- 1st place.
- 2nd place.
- 3rd place.
- 4th place.
- Any rank up to 100th place.

Admin must be able to set the coin reward for every rank.

Allow editing reward values at any time.

### Reward distribution schedule

All leaderboard rewards must be credited to the Deposit Wallet.

Use Asia/Kolkata timezone.

- Daily: distribute at 11:00 PM every day.
- Weekly: distribute at 11:00 PM on the configured week-ending day.
- Monthly: distribute at 11:00 PM on the last calendar day of the month.

The system must calculate the leaderboard from genuine eligible activity.

Important:

- Use deterministic ranking and tie-breaking rules.
- Store a snapshot of the leaderboard before distribution.
- Ensure every rank reward is distributed only once per period.
- Prevent duplicate rewards after server restarts or scheduler retries.
- Keep reward distribution history.
- Do not silently change a finalized leaderboard after its rewards are paid.

## SECTION 15 — SETTINGS

Create an Admin Settings section.

Admin can:

- Change their own password.
- View account information.
- Log out.
- Manage available general system settings.

Password changes must invalidate old sessions.

---

# PART 3 — MANAGER STAFF PORTAL

The Manager has a completely separate domain and login page.

Manager must never access the Main Admin Panel.

Manager's portal contains these sections:

## 1. Manager Dashboard

Show useful overview statistics:

- Total users.
- Active users.
- Pending withdrawals.
- Upcoming tournaments.
- Ongoing tournaments.
- Completed tournaments.

## 2. Withdrawals

Manager can see all withdrawal requests and perform the same permitted withdrawal management operations as the Admin.

Include:

- User details.
- UPI ID.
- Copy UPI ID.
- Copy withdrawal amount.
- Approve/reject controls.
- Rejection notice.
- Withdrawal history.

All payment restrictions and audit logs must remain enforced.

## 3. Users

Manager can access the user list and the same permitted user-management operations as the Admin.

Include search, user details, ban/unban, add/deduct coins, password reset and user history.

Every action must be recorded with the Manager's identity.

## 4. Notifications

Manager can send notifications using the same existing external push notification system.

Support optional title, subtitle, image and redirect link.

## 5. Tournaments

This is the main operational section for Managers.

When Manager opens the Tournaments section, display all active esports game cards.

Clicking a game card opens that game's tournament management page.

At the top, provide an **Add Tournament** button.

### Tournament creation fields

- Tournament Title — required.
- Tournament Image — required.
- Date — required.
- Time — required.
- About — optional.
- Rules — optional.
- Total Slots — optional.
- Entry Fee — optional.
- Prize Pool — optional.
- Per Kill Reward — optional.

Validate numeric fields and prevent invalid values.

After creation, display the tournament in the relevant game and app sections.

### Tournament actions

Manager can:

- View tournament.
- Edit tournament.
- Delete tournament where safe.
- Copy tournament.
- View joined players.
- View tournament status.

### Copy tournament feature

When Manager clicks Copy:

- Open a modal asking for the new date and time.
- Manager selects the date and time.
- Click Confirm.
- Create a fresh duplicate tournament with a new unique ID.
- Preserve the applicable tournament configuration.
- Do not copy old Room ID or Password.
- Do not copy old participants, results or payment records.

### Automatic daily tournament recreation

Add a toggle for every game card:

**Recreate Every Day**

When enabled:

- All eligible tournament templates under that game are used to create the next day's tournaments.
- Automatically run at 1:00 AM Asia/Kolkata.
- Generate fresh tournament records.
- Use the next calendar day's date and the template's configured schedule.
- Do not duplicate tournaments if the scheduler runs twice.
- Do not copy old Room IDs, passwords, participants or results.
- Do not recreate deleted or inactive templates.

Provide clear ON/OFF status.

### Automatic cancellation if Room ID/Password is missing

Add another toggle for every game card:

**Cancel If Room ID & Password Are Not Published On Time**

When enabled:

- Check every tournament against its scheduled start time.
- Both Room ID and Password must be published no later than 5 minutes after the scheduled start time.
- If either one is missing at the deadline, automatically cancel the tournament.
- Refund every eligible joined player 100% of their original entry fee.
- Refund to the exact wallet source from which the entry fee was deducted.
- Move the tournament into the game's Completed section with a clearly visible CANCELLED tag.
- Store the cancellation reason and timestamp.
- Notify affected users.

If both credentials are published before the deadline, do not automatically cancel the tournament.

Refunds must be atomic, idempotent and protected against duplicate processing.

These settings must work across all relevant games.

---

# PART 4 — WORKER STAFF PORTAL

Worker has a completely separate domain and login page.

Worker must never access the Main Admin Panel or Manager Panel.

## Worker account creation

When Admin clicks Create Worker:

1. Display all available esports game cards.
2. Admin selects one game.
3. Admin confirms the selection.
4. Admin enters the Worker name, username and password.
5. Create the Worker account.
6. Show the separate Worker login URL.

Each Worker can be assigned to one selected game through this creation flow.

## Worker Dashboard

After login, display only the game assigned to that Worker.

Show exactly three tournament sections:

- Upcoming.
- Ongoing.
- Completed.

Only show tournaments belonging to the assigned game.

Display tournament title, image, date and time.

### Upcoming tournaments

Each tournament has a **Send Room ID & Password** button.

On clicking it, open a form containing:

- Room ID.
- Room Password.

Both fields are required.

After clicking Send:

1. Validate both fields on the backend.
2. Save the credentials.
3. Change the tournament status from Upcoming to Ongoing.
4. Send a real external push notification to all successfully joined players.
5. Include the Room ID and Room Password in the notification.
6. Display the tournament in the Worker portal's Ongoing section.
7. Update the mobile app's tournament status.
8. Move joined players from the app's Upcoming tournament list to its Ongoing list.
9. Display the tournament under the Ongoing section of the relevant game.

### Credential updates

If Worker entered an incorrect Room ID or Password:

- Allow editing credentials during the permitted update window.
- Save the new credentials.
- Send another external push notification to joined users with the updated details.
- Record the old and new credentials in a secure audit log.

**Important restriction:** The Worker may update Room ID/Password only during the first 5 minutes after the initial successful credential submission. After that window, editing must be blocked.

After the deadline, only an authorized Admin/Manager can make an exceptional correction through a controlled and audited process.

### Completed tournaments

Worker can view completed tournament information but cannot modify results or credentials.

Worker must not have access to other games or unrelated staff features.

---

# PART 5 — RESULT UPDATER STAFF PORTAL

Result Updater has a completely separate domain and login page.

## Result Updater account creation

When Admin creates a Result Updater:

- Show all esports game cards.
- Allow Admin to select multiple games.
- Confirm the selected games.
- Enter name, username and password.
- Create account.
- Display the Result Updater's separate login URL.

## Result Updater Dashboard

After login:

- Display only assigned game cards.
- Clicking a game card displays its Ongoing tournaments.
- Show tournament image, title, date and time.

Each ongoing tournament must have a **Submit Result** button.

## Submit Result

When clicked:

Display all players who successfully joined that specific tournament.

For each player, show:

- Player's in-app username.
- Player's registered name, if available.
- Kills.
- Position.
- Coin Reward.

Kills, Position and Coin Reward are independently optional.

The Result Updater must not be required to enter all three values for every player.

### Prize pool restrictions

The total rewards distributed for a tournament must never exceed its configured Prize Pool.

For example:

If Prize Pool = 1,000 coins, the combined rewards entered for all players cannot exceed 1,000 coins.

Enforce this on the backend.

If Per Kill Reward was configured:

- Calculate the applicable kill reward using the configured per-kill value and recorded kills.
- Display the calculation clearly.
- Do not double-count the same reward.
- Include all applicable rewards in the tournament's total prize pool validation.

If a tournament has no configured Prize Pool, follow a clearly defined safe validation rule and do not allow unlimited payouts.

### Optional notice

At the top of the result form, add an optional Result Notice field.

If provided, display it on the tournament's result details screen in the app.

### Confirm Update Result

At the bottom, add a **Confirm Update Result** button.

On confirmation:

1. Validate all player results.
2. Validate total payout against the Prize Pool.
3. Save the results atomically.
4. Credit the eligible rewards to each player's Withdrawal Wallet.
5. Mark the tournament as Completed.
6. Move it into the game's Completed tournament section.
7. Notify joined players that results are available.
8. Make results publicly viewable inside the app.

### Important: Results are final

Once the Result Updater successfully publishes a tournament result:

- The tournament becomes Completed.
- The Result Updater cannot edit the result.
- The Result Updater cannot submit another result for that tournament.
- Repeated requests must not create duplicate wallet credits.
- Any exceptional correction must require authorized Admin intervention with a complete audit trail.

### Completed tournament display in the app

All app users must be able to view completed tournament results, including users who did not join.

In the Completed section of each game, show tournament cards with:

- Tournament Image.
- Tournament Title.
- Prize Pool.
- Per Kill Reward.

When a user opens a completed tournament card, display:

- Tournament image.
- Tournament title.
- Optional result notice.
- Player result table.

Table columns:

- Player Name.
- Kills.
- Position.
- Reward.

Display all joined players and their published results.

---

# PART 6 — CUSTOMER SUPPORT STAFF PORTAL

Customer Support has its own completely separate domain and login page.

## Account creation

Admin creates Customer Support accounts using:

- Name.
- Username.
- Password.

After creation, show the dedicated Customer Support login URL.

Admin can create multiple Customer Support accounts.

## Customer Support Dashboard

Customer Support can access the user management interface with the permitted user operations.

Display:

- User list.
- Username.
- Mobile number.
- Gmail.
- Wallet balances.
- Account status.

Include user search.

Customer Support can perform the permitted actions:

- View user details.
- Ban/unban users.
- Add coins.
- Deduct coins.
- Reset password.
- View user transaction history.
- Send notifications.

Use the same secure backend wallet logic as the Main Admin Panel.

## CS Logs — Main Admin only

Add a separate section in the Main Admin Panel named:

**Customer Support Activity Logs**

Record every action performed by every Customer Support account.

Examples:

- Which user was banned.
- Which user was unbanned.
- Which user received coins.
- Which user had coins deducted.
- Which user's password was reset.
- Which notification was sent.
- Any other supported user-management action.

Each log must include:

- Staff name.
- Staff ID.
- Action type.
- Target user ID.
- Target username.
- Amount, if applicable.
- Previous wallet balance.
- New wallet balance.
- Reason, if applicable.
- Timestamp.
- Transaction/reference ID.
- Action success/failure status.

Admin must be able to filter logs by staff member, user, action type and date range.

Logs must be immutable to staff accounts.

## Customer Support notifications

Provide a dedicated notification section in the Customer Support portal.

Support optional:

- Title.
- Subtitle/body.
- Image.
- Redirect link.

Use the same real external push notification infrastructure.

---

# PART 7 — WALLET ARCHITECTURE (CRITICAL)

The application must maintain separate wallet categories and follow these rules consistently.

### Deposit Wallet

Deposit Wallet receives:

- Successful deposits.
- Redeem code rewards.
- Referral rewards.
- Daily leaderboard rewards.
- Weekly leaderboard rewards.
- Monthly leaderboard rewards.

Referral rewards remain locked until the referred user's first successful deposit.

### Withdrawal Wallet

Withdrawal Wallet receives:

- Rewards distributed after Result Updater publishes tournament results.

Use the existing tournament entry-fee deduction and refund source tracking.

### General wallet rules

- Every balance change must create a ledger transaction.
- Never directly overwrite wallet balances without a corresponding ledger entry.
- Never allow negative balances.
- Every credit/debit operation must be atomic.
- Prevent duplicate transactions.
- Maintain transaction references.
- Show correct balances throughout the mobile app.
- Refund to the exact original source wallet.
- Keep financial history even when a user or tournament is removed from the active interface.

Do not mix Deposit Wallet and Withdrawal Wallet balances.

---

# PART 8 — REMOVE UNREQUESTED OLD FEATURES

Audit the current application and remove obsolete or unwanted sections and workflows that are not part of this new specification.

Examples include old Ads Management, Tickets and other unrelated modules that are not requested here.

Do not remove essential dependencies, authentication, wallet infrastructure, payment integrations, tournament records, push notification infrastructure or financial history just because they are used by an older feature.

Remove obsolete UI, routes and APIs safely after checking dependencies.

Do not leave broken navigation links or empty menu items.

The new panel must contain only the features required by this specification and necessary supporting system functionality.

---

# PART 9 — BACKEND, DATABASE AND AUTOMATION REQUIREMENTS

This is a real production system, not a static UI demo.

Before implementing anything:

1. Inspect the entire existing project.
2. Identify frontend architecture.
3. Identify backend architecture.
4. Inspect database tables and relationships.
5. Inspect existing authentication.
6. Inspect wallet and transaction logic.
7. Inspect payment gateway integrations.
8. Inspect push notification infrastructure.
9. Inspect tournament creation and status logic.
10. Inspect the current deployment/domain setup.

Reuse working systems where appropriate.

Create or migrate database structures for:

- Staff accounts and role permissions.
- Staff sessions and session invalidation.
- Game assignments.
- Tournament templates.
- Tournament automation settings.
- Tournament Room ID/Password history.
- Tournament cancellation and refund records.
- Player results.
- Result publication locks.
- Separate wallet balances and ledger transactions.
- Redeem codes and redemption records.
- Referral relationships and locked rewards.
- Notification records and delivery responses.
- Hero banners and intro media.
- Default profile images.
- Custom profile image unlocks.
- Leaderboard snapshots and reward distributions.
- Customer Support activity logs.
- Withdrawal processing and payment references.
- Salary configuration and salary history if the existing staff salary feature is retained.

Use backend cron/scheduler jobs for:

- Daily tournament recreation at 1:00 AM Asia/Kolkata.
- Tournament cancellation checks at the 5-minute deadline.
- Daily leaderboard distribution at 11:00 PM.
- Weekly leaderboard distribution at the configured week-ending time.
- Monthly leaderboard distribution on the last calendar day at 11:00 PM.
- Other required expiry and cleanup jobs.

All scheduled operations must be timezone-aware, retry-safe and idempotent.

Do not depend on the user's mobile app being open for these operations.

---

# PART 10 — PERMISSIONS AND SECURITY

Create strict role-based access control.

Main Admin:
- Full system access.

Manager:
- User management, withdrawals, notifications and tournament management as specified.

Worker:
- Only assigned game tournaments and Room ID/Password operations.

Result Updater:
- Only assigned game results and eligible ongoing tournaments.

Customer Support:
- Permitted user management and notifications.

All restrictions must be enforced by backend APIs.

Never rely only on hiding frontend buttons.

Also implement:

- Password hashing.
- Session revocation.
- Secure authentication.
- Rate limiting.
- Input validation.
- File upload validation.
- Audit logs.
- Protection against IDOR.
- Protection against SQL injection and XSS.
- CSRF protection where applicable.
- Safe error handling.
- Secure API authorization.
- Atomic financial operations.

---

# PART 11 — UI/UX QUALITY REQUIREMENTS

The Main Admin and all Staff Portals must have a consistent MINI MAX design language but independent layouts.

Each portal should have:

- Its own login page.
- Its own dashboard.
- Its own sidebar.
- Its own navigation.
- Its own account/profile menu.
- Its own logout function.
- Role-appropriate cards, tables and forms.

Do not simply duplicate the entire Admin Panel and hide buttons for staff.

Each staff dashboard must show only the tools needed for that role.

Use polished empty states, loading skeletons, confirmation modals, success/error notifications, responsive tables and pagination.

The UI must look like a finished professional esports management platform.

---

# PART 12 — IMPLEMENTATION ORDER AND ACCEPTANCE TESTS

Do not attempt a superficial implementation where only the frontend looks complete.

Implement and test in this order:

1. Inspect existing architecture and create a safe backup/checkpoint.
2. Build separate domains and authentication for all five portals.
3. Build Main Admin Panel and its 15 sections.
4. Build Manager Portal.
5. Build Worker Portal.
6. Build Result Updater Portal.
7. Build Customer Support Portal.
8. Connect all panels to the real backend.
9. Implement wallet rules and financial safety.
10. Implement tournament automation and cancellation/refunds.
11. Implement notifications and media management.
12. Implement referral, redeem code and leaderboard systems.
13. Run database migrations.
14. Test all permissions and financial workflows.
15. Verify every portal independently.

### Mandatory test cases

- Admin login cannot be used to access a staff dashboard.
- Manager cannot access Worker or Result Updater routes.
- Worker cannot access an unassigned game.
- Result Updater cannot access unassigned games.
- Customer Support cannot access admin-only settings.
- Changing a staff password immediately invalidates existing sessions.
- Disabling a staff account blocks further access.
- Daily tournament recreation cannot create duplicates.
- Missing Room ID or Password triggers the correct automatic cancellation.
- Cancellation refunds the exact original wallet source exactly once.
- Worker credential updates stop after the allowed 5-minute window.
- Result publication cannot exceed the configured Prize Pool.
- Result rewards enter the Withdrawal Wallet.
- Result Updater cannot edit a published result.
- Referral rewards remain locked until the first successful deposit.
- Referral rewards unlock exactly once.
- Redeem codes cannot be redeemed twice by the same user.
- Redeem code maximum user limits are enforced.
- Withdrawal rejection restores reserved funds correctly.
- Successful withdrawal cannot be paid twice.
- Leaderboard rewards are distributed exactly once.
- External notifications use real push infrastructure.
- Invalid or expired device tokens are handled correctly.
- Uploaded files are validated and optimized.

---

# FINAL NON-NEGOTIABLE INSTRUCTIONS

1. Completely rebuild the current incorrect Admin/Staff Panel architecture.
2. Five separate portals must exist on five separate hostnames.
3. Every portal must have its own login page and independent authentication.
4. Staff accounts are created and managed only by Main Admin.
5. Never put staff dashboards inside the Main Admin Panel.
6. Implement every section and workflow described above.
7. Do not use dummy data, fake API responses or simulated payment success.
8. Do not break existing working mobile app functionality.
9. Do not destroy existing user accounts, wallet balances, payment records or tournament history.
10. Do not mark a feature as complete until its backend, frontend, database and permissions are connected and tested.

Before coding, provide a short architecture plan identifying the five domains, their routes, authentication boundaries, backend permissions and database changes.

Then implement the complete system.

At the end, provide:

- All five portal URLs.
- Admin-created staff account workflow.
- Database migration summary.
- Required DNS records.
- Required environment variables.
- Cron/scheduler configuration.
- Features successfully implemented.
- Features that still require external credentials or deployment configuration.
- Test results, including any failures.

**The final result must be a fully connected MINI MAX management ecosystem — not one Admin Panel with four staff sections inside it.**

---

# MINI MAX — ADMIN DASHBOARD FINANCIAL ANALYTICS UPGRADE

Upgrade the Main Admin Dashboard with a complete financial analytics system.

Do not create dummy statistics. Every figure must be calculated from actual database transactions and verified payment records.

## 1. DASHBOARD SUMMARY CARDS

Add the following cards:

1. Total Users
2. Total Active Users
3. Total Deposit Amount
4. Total Withdrawal Amount
5. Total Profit
6. Total Referrals
7. Today's Deposits
8. Today's Withdrawals

Each card must display both the amount/count and its relevant comparison or additional information.

### Date filter

At the top of the dashboard, add a global date filter:

- Today
- Yesterday
- This Week
- This Month
- Last Month
- This Year
- Lifetime
- Custom Date Range

All applicable cards, charts and analytics must update according to the selected filter.

Use Asia/Kolkata timezone for date boundaries.

## 2. TOTAL PROFIT — CORRECT CALCULATION

Create a dedicated Total Profit calculation using actual business revenue and costs.

Do NOT calculate profit as Total Deposits - Total Withdrawals.

Use this formula:

Net Profit = Actual Tournament Earnings + Other Verified Platform Revenue - Actual Business Expenses

### Tournament Earnings

Calculate:

Tournament Earnings = Entry Fees Collected - Tournament Prizes Paid - Entry Fee Refunds

Use only completed and financially settled tournaments.

If entry fees are retained by the platform, count the retained amount as tournament revenue.

Do not count cancelled tournament entry fees as revenue.

### Other Revenue

Include only genuine verified revenue sources, such as actual payment gateway fees retained by the platform or other configured revenue streams.

Do not count deposits, wallet transfers, referral coins or redeem-code credits as revenue.

### Expenses

Subtract actual recorded business expenses.

Do not automatically treat every user withdrawal as a business expense. User withdrawals are wallet liabilities/payouts, not necessarily platform operating expenses.

### Profit display

Show:

- Total Tournament Revenue
- Total Prize Money Paid
- Total Refunds
- Other Verified Revenue
- Total Recorded Expenses
- Net Profit

If expense records or required financial data are missing, clearly show that the profit is incomplete or provisional. Never invent missing costs.

## 3. DEPOSIT ANALYTICS

Create a clickable Total Deposits card.

Display:

- Total Deposit Amount.
- Number of Successful Deposits.
- Pending Deposits.
- Failed Deposits.
- Today's Deposit Amount.
- Average Deposit Amount.

When Admin clicks the Today's Deposits card, open a dedicated Deposit Logs page automatically filtered to today.

### Deposit Logs

Display:

- Serial Number.
- Username.
- User ID.
- Mobile Number.
- Deposit Amount.
- Payment Gateway.
- Gateway Transaction ID.
- UPI/Payment Reference, if available.
- Payment Status.
- Request Date and Time.
- Successful Payment Date and Time.

Add search by username, mobile number and transaction ID.

Add filters for date, gateway and payment status.

### IMPORTANT — PAYMENT GATEWAY VERIFICATION

Fetch deposit records from the existing backend payment transaction database, which must be synchronized with verified gateway callbacks/webhooks.

Where the payment gateway provides a supported transaction history API, use it for reconciliation.

Do not assume that a payment exists simply because a user clicked Pay or returned to the app.

Only count deposits as successful after backend verification.

Prevent duplicate records using unique gateway transaction references.

Display pending, failed and successful transactions separately.

## 4. WITHDRAWAL ANALYTICS

Make the Total Withdrawals card clickable.

Display:

- Total Withdrawal Requests.
- Total Requested Amount.
- Total Successfully Paid Amount.
- Pending Amount.
- Rejected Amount.
- Number of Successful Payouts.

On clicking Today's Withdrawals, open Withdrawal Logs filtered to today.

Display:

- Username.
- User ID.
- Withdrawal Amount.
- UPI ID.
- Payout Reference.
- Withdrawal Status.
- Request Date.
- Payment Date.

Only count successfully paid withdrawals as actual completed payouts.

## 5. REFERRAL ANALYTICS

Add a clickable Total Referrals card.

Display:

- Total Referral Registrations.
- Successful Referrals.
- Pending First Deposits.
- Unlocked Referral Rewards.
- Locked Referral Rewards.
- Total Referral Coins Distributed.

Show referral history with referrer, referred user, registration date, first deposit status and reward status.

Referral coin credits must not be counted as platform revenue.

## 6. ACTIVE USERS

Total Users:
All registered user accounts, including currently inactive accounts, subject to the project's account deletion policy.

Total Active Users:
Unique users who performed at least one qualifying activity during the selected period.

Define qualifying activity using actual app activity, such as authenticated app usage, tournament participation or verified transactions.

Do not count background API requests or automated bot traffic as active users.

Show both figures separately.

## 7. DASHBOARD CLICK ACTIONS

Every summary card should open its corresponding detailed analytics page.

Examples:

- Today's Deposits → Today's Deposit Logs.
- Total Deposits → Deposit History.
- Total Withdrawals → Withdrawal History.
- Total Users → User Management.
- Total Referrals → Referral Analytics.
- Total Profit → Profit Breakdown.

Preserve the selected date filter when navigating to the detail page.

Provide a Back button to return to the dashboard.

## 8. CHARTS

Add professional charts for:

- Daily Deposit Trends.
- Daily Withdrawal Trends.
- Tournament Revenue.
- Prize Money Distribution.
- Net Profit Trends.
- New User Registrations.
- Referral Registrations.

Charts must respond to the global date filter.

## 9. FINANCIAL DATA ACCURACY

All analytics must be calculated on the backend using actual database records.

Requirements:

- Use transaction IDs to prevent duplicate counting.
- Use correct transaction statuses.
- Use successful payment timestamps, not just request timestamps.
- Handle refunds and reversals.
- Avoid double-counting gateway callbacks.
- Use consistent timezone handling.
- Keep financial records immutable.
- Support pagination and server-side filters.
- Add export functionality for authorized admins.

Create automated tests for all financial calculations.

## 10. FINAL REQUIREMENT

I want a dashboard where I can understand:

- How much money users deposited.
- How much money was actually paid out.
- How much tournament revenue the platform generated.
- How much prize money was distributed.
- How much was refunded.
- How many users registered and remained active.
- How many referrals happened.
- What the actual platform profit was.

Do not mix wallet balances, deposits, withdrawals, referral rewards and business revenue.

The figures must reconcile with the underlying transaction records.

---

# MINI MAX — COMPLETE PREMIUM UI/UX DESIGN SYSTEM IMPLEMENTATION

I want you to implement a complete professional UI/UX redesign for the entire MINI MAX management ecosystem.

This applies to all five independent portals:

1. Main Admin Panel.
2. Manager Panel.
3. Worker Panel.
4. Result Updater Panel.
5. Customer Support Panel.

## DESIGN DIRECTION

Create a premium esports command-center experience combined with a modern SaaS analytics dashboard.

The interface should feel polished, powerful, minimal, and professional.

Avoid generic Bootstrap dashboards and outdated admin templates.

## BRAND COLORS

Use this design system consistently:

* Main background: #17111F
* Sidebar background: #130F19
* Primary card background: #211A2B
* Elevated surface: #292136
* Primary purple: #6D28D9
* Purple hover: #7C3AED
* Purple highlight: #A78BFA
* Gold accent: #D4AF37
* Primary text: #F8FAFC
* Secondary text: #A69BB5
* Border: #352A43
* Success: #22C55E
* Danger: #EF4444
* Warning: #F59E0B

Do not use gold for ordinary buttons or every card. Reserve it for important premium highlights.

## TYPOGRAPHY

Use Inter or Plus Jakarta Sans.

* Page headings: 24–30px.
* Section headings: 18–22px.
* Card values: 24–32px.
* Body text: 14–15px.
* Table text: 13–14px.
* Labels: 12–13px.

Maintain excellent hierarchy and readability.

## LOGIN PAGE DESIGN

Create five individually branded login pages, one for each portal.

Each page must contain:

* MINI MAX logo.
* Portal-specific role title.
* Premium dark background.
* Subtle esports-inspired visual composition.
* Username input.
* Password input with show/hide icon.
* Remember me option.
* Secure Sign In button.
* Clear validation and loading states.
* Forgot-password or admin-assisted recovery flow.
* Footer with version and copyright.

Use the same design language while making the portal identity clear.

Never mix staff authentication with Main Admin authentication.

## MAIN ADMIN LAYOUT

Create:

* Fixed collapsible left sidebar.
* Top header with search, notification bell and admin profile.
* Breadcrumb navigation.
* Main content area.
* Responsive layout.

Use the exact Admin sections from the functional specification.

Sidebar must contain all required Admin sections with proper Lucide icons.

Active navigation should use a purple background/highlight.

On smaller screens, sidebar should become a mobile drawer.

## ADMIN DASHBOARD

Design a detailed financial analytics dashboard.

Top area:

* Dashboard heading.
* Date filter.
* Profile and notification controls.

Summary cards:

* Total Users.
* Active Users.
* Total Deposits.
* Total Withdrawals.
* Total Profit.
* Total Referrals.
* Today's Deposits.
* Today's Withdrawals.

Use different subtle icon treatments and clear values.

Add:

* Financial trend charts.
* Deposit/withdrawal analytics.
* Tournament earnings breakdown.
* Profit analysis.
* Recent transactions.
* Recent tournament activity.

Every relevant card must be clickable and navigate to its corresponding detailed page.

Display sample data only in development previews. Production must use real backend values.

## STAFF PORTAL DESIGN

Each staff portal must have a separate layout, login and dashboard.

Manager:

* Tournament operations.
* Users.
* Withdrawals.
* Notifications.
* Tournament automation.

Worker:

* Assigned game.
* Upcoming/Ongoing/Completed tabs.
* Room ID/Password entry.
* Credential update window.

Result Updater:

* Assigned games.
* Ongoing tournaments.
* Player result-entry table.
* Prize Pool remaining indicator.
* Final submission confirmation.

Customer Support:

* User search.
* User list.
* User details.
* Wallet adjustment.
* Ban/unban.
* Notifications.

Do not show unnecessary Admin navigation to staff.

## TABLES AND FORMS

Create reusable professional components.

Tables:

* Sticky header.
* Search.
* Filters.
* Pagination.
* Sortable columns where useful.
* Status badges.
* Row action menus.
* Empty and loading states.

Forms:

* Clear labels.
* Helpful placeholders.
* Inline validation.
* Required field indicators.
* Save/cancel actions.
* Confirmation for destructive actions.

Use consistent modal sizing and spacing.

## VISUAL EFFECTS

* Subtle glassmorphism.
* Restrained purple glow.
* Smooth hover states.
* 150–200ms transitions.
* Clean shadows.
* Fine borders.
* No excessive blur.
* No excessive neon.
* No unnecessary animations.

## RESPONSIVE DESIGN

Support desktop, tablet and mobile.

Desktop:

* Full sidebar and multi-column dashboard.

Tablet:

* Collapsible sidebar and adaptive grids.

Mobile:

* Drawer navigation.
* Single-column cards.
* Responsive forms.
* Horizontally scrollable or adaptive tables.
* Comfortable touch targets.

## DESIGN CONSISTENCY

Create reusable design tokens and components for all five portals.

The portals must share visual consistency without sharing navigation or authorization.

Preserve every existing backend feature and business workflow.

Do not replace real functionality with visual-only mockups.

## IMPLEMENTATION PROCESS

1. Inspect existing frontend framework and component structure.
2. Create a reusable MINI MAX design system.
3. Redesign all five login pages.
4. Redesign the Main Admin dashboard and sections.
5. Redesign each staff dashboard independently.
6. Apply responsive behavior.
7. Connect all existing backend actions.
8. Test navigation, forms, modals, tables, filters and authentication.
9. Compare all pages for consistent spacing, typography and color.
10. Verify no existing working feature has been broken.

Do not stop after redesigning only the dashboard. Apply the design system consistently to every page, including detail pages, tables, configuration forms, login pages and settings.

The final result must look like a premium production-ready esports management platform.

---

# ADDENDUM — 2026-12-16 user follow-up

"and this time remove all old things"

Sent after the user reacted to a local-build screenshot preview of the current admin panel with: this looks like the old panel, not the new one described above. Investigation at that point confirmed: no other branch or repository contains a different/newer implementation — `claude/lucid-volta-ispwb4` (the only branch with any of this work) already contains substantial prior progress toward this exact spec (5-portal architecture, the 15 admin sections, dashboard financial analytics, referral locking, deposit/withdrawal log enhancements), built incrementally across many prior sessions without the full spec text available (it had been lost to context compaction earlier in a long-running session). The user's objection is that the implementation still has old/legacy elements left in place alongside the new ones (e.g. a legacy permission-preset "Staff" + "Permission Presets" admin section sitting next to the new "Staff Management" 4-role system), and that the premium UI/UX design system (exact color tokens, typography, login pages per portal, etc.) above has not actually been applied. Treat this addendum as part of the spec: audit the live implementation against every part above, remove what is genuinely superseded/obsolete, and apply the design system consistently, without breaking real data or working functionality.
