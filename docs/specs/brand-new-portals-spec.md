# MINI MAX — COMPLETE BRAND-NEW ADMIN & STAFF PORTAL DEVELOPMENT

*(Pasted by the user on 2026-12-19, verbatim, as a single message titled "CRITICAL INSTRUCTIONS — READ BEFORE DEVELOPMENT.")*

## CRITICAL INSTRUCTIONS — READ BEFORE DEVELOPMENT

I want a completely brand-new Admin Panel and four completely separate Staff Panels for my MINI MAX application.

DO NOT MODIFY THE OLD ADMIN PANEL. DO NOT BUILD THE NEW ADMIN PANEL INSIDE THE OLD ADMIN PANEL.

The new Admin Panel must be developed separately with its own independent login page, dashboard, layout, navigation and domain.

The four staff portals must also be completely separate from the Main Admin Panel.

### 1. FIVE SEPARATE PORTALS AND DOMAINS

Build exactly these five independent portals:

1. Main Admin Panel
2. Manager Panel
3. Worker Panel
4. Result Updater Panel
5. Customer Support Panel

Each portal must have:

* Its own separate domain or subdomain.
* Its own login page.
* Its own dashboard.
* Its own navigation and interface.
* Its own role-specific permissions.
* Its own authentication and session handling.

The domains must be independently configurable for deployment.

Important distinction: The Main Admin Panel must NOT contain the actual Manager, Worker, Result Updater or Customer Support dashboards. The Main Admin Panel will only have a Staff Management section where the Admin creates and manages staff accounts and gives them their respective portal login details and URLs. When a staff member logs in, they must enter their own separate portal and see only the dashboard and functionality assigned to their role. Do not combine these five portals into one dashboard or one login system with role-switching UI. Multiple staff accounts must be supported for all four staff roles.

## PART 1 — MAIN ADMIN PANEL

### 2. BRAND-NEW ADMIN PANEL DESIGN

Completely build a new Admin Panel from scratch.

* Do not reuse the old Admin Panel layout.
* Do not continue working inside the old Admin Panel UI.
* Create a new layout, sidebar, header, dashboard, pages, tables, forms and login page.
* Keep the existing mobile application separate from this redesign.
* Do not delete or damage the existing mobile application, its backend, database, payment integrations or user records.

Design System: Arctic Glass — Premium Liquid Glass. Use the previously specified Arctic Glass design system. Default theme: WHITE / LIGHT. Use:

* Main background: #EAF1F8
* Secondary background: #F2F6FB
* Sidebar: #E5EDF7
* Glass surfaces: rgba(255,255,255,0.76)
* Elevated glass: rgba(255,255,255,0.90)
* Primary blue: #397DCE
* Main text: #15243A
* Secondary text: #65758A
* Border: rgba(124,151,183,0.22)

Use premium glass cards, subtle shadows, clean spacing, rounded corners and filled icons. The interface must look professional, clean, modern and consistent. Do not use the old purple/dark Admin Panel design.

**The Admin Panel must support Light and Dark theme switching from Settings. White/Light must be the default theme.**

Use the existing Admin logo already available in the project. Do not generate a new logo.

### 3. ADMIN LOGIN PAGE

Create a separate Main Admin login page.

* Use the existing Main Admin logo.
* Username field.
* Password field.
* Password visibility toggle.
* Sign In button.
* White Arctic Glass design.
* Login using the Admin username and password.
* Successful login redirects to the new Main Admin dashboard.

Do not add public registration or additional login methods.

### 4. MAIN ADMIN DASHBOARD

Create the following dashboard cards:

1. Total Deposit Amount
2. Total Deposit Count
3. Total Withdrawal Amount
4. Total Withdrawal Count
5. Total Active Games
6. Total Upcoming Tournaments
7. Total Users
8. Total Active Users
9. Total Profit

Add date filters: Today, This Week, Monthly, Lifetime.

The cards and figures must use actual backend data.

**Total Profit Calculation.** Calculate total profit using actual recorded financial activity. Consider: deposits, withdrawals, referral activity, tournament financial activity. Do not simply display total deposits minus total withdrawals as profit. Calculate actual tournament earnings using entry fees collected, prize money paid and entry-fee refunds. Include other verified platform revenue and recorded expenses where applicable. Referral credits, wallet transfers and redeem-code credits must not be counted as business revenue. If required financial data is missing, do not show an invented profit figure.

**Deposit Logs.** When Admin clicks the Today Deposit card, open the deposit logs. Show deposit transactions fetched from the existing payment gateway integration. Use actual transaction records.

**Withdrawal Logs.** Dashboard withdrawal information must connect to the actual withdrawal records. All dashboard figures and date filters must work using backend data.

### 5. ESPORTS GAMES

Create an Esports Games section. Admin must be able to: upload/add a game, upload its game image, edit game information, replace its image, delete a game. Display uploaded games as cards. Use the uploaded game images.

### 6. APP INTRO

This section is ONLY for the intro image/video displayed when the mobile application opens. Requirements:

* Upload a 9:16 intro image.
* Upload a 9:16 intro video.
* Image display duration: 3 seconds.
* Video display duration: 5 seconds.
* Replace uploaded image/video.
* Delete uploaded image/video.

The uploaded intro media must be displayed when the mobile app opens. DO NOT ADD TITLE, SUBTITLE, DESCRIPTION, TEXT FIELDS OR OTHER UNREQUESTED OPTIONS. This section must contain only the image/video upload and management functionality.

### 7. PAYMENT GATEWAY

Use the payment gateway code and integrations already provided in the existing project. Do not replace existing gateway integrations with invented implementations. Create a proper Payment Gateway configuration section. Requirements:

* Support multiple payment gateway configurations.
* Each gateway must have its own configuration and credential fields according to the gateway implementation already present in the project.
* Allow Admin to enter and manage the required credentials.
* Make it possible to configure additional gateways later using the existing payment system.

Below the gateway configuration, add: Minimum Deposit Amount, Maximum Withdrawal Amount. These settings must be used by the actual payment and withdrawal functionality.

### 8. HERO SECTION

Create a Hero Section management page. Admin can: upload hero carousel images, add new images, edit existing images, replace images, delete images, add an optional redirect link to an image. These images must appear in the mobile app's existing hero carousel.

### 9. PROFILE IMAGES

Create a Profile Images section. Admin can upload default profile images. Requirements:

* When a new user registers, randomly assign one of the uploaded profile images.
* Save that assigned image to the user's profile.
* The same user's profile image must not randomly change on every app opening.
* Users can unlock a custom profile image using coins.
* Admin can configure the coin price for unlocking a custom profile image.
* Users can upload a custom profile image from their mobile storage.
* Maximum original image upload size: 1 MB.
* Compress the uploaded image to approximately 500 KB or less where possible.
* Apply image compression without unnecessarily damaging image quality.

### 10. CUSTOMER SUPPORT LINK

Create a Customer Support Link section. Admin can enter and update the customer support link. Display this link in the mobile application where the existing customer support option appears.

### 11. USERS

Create a complete Users management section. Display: username, mobile number, Gmail/email, wallet coins.

Admin actions: ban user, unban user, add coins, deduct coins, change password, delete user.

Search: search by mobile number, search by username.

Add a filter button with filters including: banned players, high wallet users, other relevant user filters specified for this section.

Display the total number of banned users. All user actions must affect the actual user records and wallet balances.

### 12. REDEEM CODES

Create a Redeem Codes section. Admin can create redeem codes with: redeem code, coin amount, expiry time, maximum number of users who can redeem the code.

Display: total redemptions, remaining redemptions, expiry information.

Admin must also be able to configure how many coins a user must pay to unlock the Redeem Code feature in the mobile app. Coins received through redeem codes must be credited to the user's Deposit Wallet.

### 13. NOTIFICATIONS

Create a notification dashboard. Admin can send real external Android push notifications. These must be actual device notifications, similar to WhatsApp notifications, not merely notifications visible inside the app.

Notification fields: Title — optional. Subtitle/body — optional. Image — optional. Redirect link — optional.

Use the existing push notification infrastructure/provider in the project. The notification system must actually deliver notifications to the intended app users.

### 14. REFERRAL SYSTEM

Create a Referral System section. Admin can configure: referral app link, registration reward for the referred user, reward for the person who referred the user, maximum referral limit per user.

Both rewards must be credited to the Deposit Wallet.

**Referral Reward Unlock Condition.** Referral coins must remain locked until the referred user completes their first successful deposit. Example:

1. User A shares their referral code.
2. User B registers using User A's referral code.
3. User B receives the configured referral reward in their Deposit Wallet, but it remains locked.
4. User A also receives the configured referral reward in their Deposit Wallet, but it remains locked.
5. When User B completes their first successful deposit, both rewards become usable.
6. Both rewards must unlock only once.

Apply the maximum referral limit configured by Admin.

### 15. WITHDRAWALS

Create a complete Withdrawals section. Display for each withdrawal request: username, Gmail/email, mobile number, total wallet balance, withdrawal amount, UPI ID, copy UPI ID button, copy withdrawal amount button.

Admin actions: approve withdrawal, reject withdrawal. When rejecting: Admin must enter a rejection notice explaining why the request was rejected.

At the top, display: total number of withdrawal requests, total withdrawal amount.

Add a History section. Admin can filter withdrawal history by date and see which requests were approved, rejected or are still pending. Display serial numbering for withdrawal requests.

### 16. STAFF MANAGEMENT

This section is ONLY for creating and managing staff accounts. Do not place the staff dashboards inside the Main Admin Panel. Create four staff account types: Manager, Worker, Result Updater, Customer Support.

Admin must be able to create multiple accounts for each role. For each staff account: enter name, enter username, enter password, select staff role, configure the required game assignment where applicable, create the account, display the corresponding separate portal URL.

The staff member will use that URL to access their own separate panel. If Admin changes a staff member's password, all active sessions of that account must be logged out. Admin must be able to manage the created staff accounts.

### 17. LEADERBOARD

Create a Leaderboard management section. Leaderboard types: Daily, Weekly, Monthly.

Admin can upload a separate Hero Section banner for the leaderboard. Admin can configure rewards for: Rank 1, Rank 2, Rank 3, Ranks 4–100.

Rewards must be credited to the Deposit Wallet.

**Reward Distribution Schedule.**

* Daily: distribute rewards every day at 11:00 PM.
* Weekly: Admin can configure the week-ending day; distribute rewards at 11:00 PM on that configured day.
* Monthly: distribute rewards at 11:00 PM on the last calendar day of the month.

Admin must be able to edit leaderboard reward settings at any time. Use the actual leaderboard rankings and configured reward amounts.

### 18. SETTINGS

Create an Admin Settings section. Admin can: change their own password, switch between Light and Dark themes. Light theme must be the default.

## PART 2 — MANAGER PANEL

### 19. MANAGER LOGIN AND SEPARATE DOMAIN

Manager must have a completely separate portal and domain. Create a separate Manager login page. Use the existing Manager logo.

Login fields: Username, Password, Sign In button. Use the same Arctic Glass design system.

After login, open the Manager dashboard. Manager must not log in through the Main Admin URL.

### 20. MANAGER DASHBOARD SECTIONS

Manager must have these sections: Dashboard, Withdrawals, Users, Notifications, Tournaments.

**Dashboard.** Create a dashboard overview for Manager.

**Withdrawals.** Manager must see all withdrawal requests. Manager must have the same withdrawal viewing and management functionality specified for Admin: view user details, view UPI ID, copy UPI ID, copy withdrawal amount, approve withdrawal, reject withdrawal, enter rejection notice, view withdrawal history, filter by date.

**Users.** Manager must have the same user management functionality specified for Admin: view user list, search users, ban/unban, add coins, deduct coins, change password, delete user, view user information.

**Notifications.** Manager must have the notification section. Manager can send actual external push notifications using the existing notification infrastructure.

### 21. MANAGER TOURNAMENT MANAGEMENT

Display all uploaded Esports Game cards. When Manager clicks a game card, show that game's tournaments. Add an Add Tournament button.

**Tournament Creation Fields.** Required: Tournament Title, Tournament Image, Date, Time. Optional: About, Rules, Total Slots, Entry Fee, Prize Pool, Per Kill Reward.

Add a Create button. After creation, the tournament must appear under its respective game.

Manager must be able to: edit tournament, delete tournament, copy tournament.

**Copy Tournament.** When Manager clicks Copy: open a popup asking for the new date and time; after selecting the new date and time, Manager confirms; create a new tournament using the copied configuration; generate a fresh tournament ID; do not copy old Room ID or Password; do not copy old participants; do not copy old results or financial records.

**Recreate Every Day Toggle.** Add a toggle named "Recreate Every Day". When enabled for a game: eligible tournaments configured for daily recreation must be recreated at 1:00 AM the next day; create fresh tournament records; use the same tournament configuration; generate new tournament IDs; do not carry forward old Room ID or Password; do not carry forward participants or results; do not recreate deleted or inactive tournaments; do not create duplicate tournaments.

**Cancel If ID & Password Are Not Published On Time Toggle.** Add a toggle named "Cancel If ID & Password Are Not Published On Time". When enabled: check whether both Room ID and Password have been published; if either is missing 5 minutes after the scheduled tournament start time, automatically cancel the tournament; refund 100% of each joined user's entry fee; refund to the exact wallet from which the entry fee was deducted; move the cancelled tournament to that game's Completed section in the mobile app; show a CANCELLED tag; send a notification to joined users.

If both Room ID and Password are submitted before the deadline, do not cancel the tournament. A cancellation and refund must not happen more than once.

## PART 3 — WORKER PANEL

### 22. WORKER LOGIN AND SEPARATE DOMAIN

Worker must have a completely separate portal and domain. Use the existing Worker logo. Create a separate login page with: Username, Password, Sign In. Use the Arctic Glass design system.

### 23. WORKER ACCOUNT CREATION BY ADMIN

When Admin clicks Create Worker: show all available Esports Game cards; Admin selects one game; Admin confirms the selected game; show fields for Name, Username and Password; Admin creates the Worker account; display the Worker Panel URL.

A Worker can be assigned to one selected game.

### 24. WORKER DASHBOARD

After login, Worker can see only the game assigned to that Worker. Show the assigned game's tournaments in three sections: Upcoming, Ongoing, Completed. Each tournament must display its date and time.

For each Upcoming tournament, show a button "Send ID & Password". When clicked, open two input fields: Room ID, Room Password. Both fields are required.

### 25. SENDING ROOM ID AND PASSWORD

After Worker submits both fields: save the Room ID and Password; send an external push notification to all joined users including the tournament identity and submitted Room ID and Password; move the tournament from Upcoming to Ongoing in the Worker Panel; move the tournament to the game's Ongoing section in the mobile app; move the joined user's tournament from Upcoming to Ongoing in the mobile app.

In the mobile app, show the tournament under the user's existing three cards: Ongoing, Upcoming, Completed. The tournament must move from Upcoming to Ongoing for joined users.

**Room ID and Password Editing.** Worker can correct or update Room ID and Password within the first 5 minutes after their initial submission. When updated: save the updated credentials; send another external push notification to joined users with the updated credentials. After 5 minutes from the initial submission: Worker cannot edit or update the Room ID; Worker cannot edit or update the Password.

## PART 4 — RESULT UPDATER PANEL

### 26. RESULT UPDATER LOGIN AND SEPARATE DOMAIN

Create a completely separate Result Updater portal and domain. Use the existing Result Updater logo. Create a separate login page with: Username, Password, Sign In. Use the Arctic Glass design system.

### 27. RESULT UPDATER ACCOUNT CREATION

When Admin creates a Result Updater: display all Esports Game cards; allow Admin to select multiple game cards; Admin confirms the selected games; enter Name, Username and Password; create the account; display the Result Updater Panel URL.

A Result Updater can access only the games assigned by Admin.

### 28. RESULT UPDATER DASHBOARD

After login: display assigned game cards; when Result Updater clicks a game, show only its Ongoing tournaments; display tournament date and time; show a Submit Result button.

### 29. SUBMIT RESULT

When Result Updater clicks Submit Result: display the list of joined players. For each joined player, show: player's registered name, player's mobile app username.

Add the following optional result fields: Kills, Position, Coin Reward. All three fields must be independently optional. Add an optional Result Notice section.

**Prize Pool Restriction.** The total reward distributed to players must not exceed the Prize Pool configured for that tournament. The Result Updater must not be able to distribute more coins than the configured Prize Pool. If Per Kill Reward was configured, calculate the kill rewards using that configured rate. Do not count or credit the same reward twice.

**Confirm Update Result.** Add a button "Confirm Update Result". When clicked: save the submitted results; credit the rewards to the players' Withdrawal Wallet; mark the tournament Completed; move the tournament into the game's Completed section in the mobile app; make the completed tournament visible to all app users; send notifications to joined users.

After publication, the Result Updater must not be able to edit or resubmit the result.

## PART 5 — COMPLETED TOURNAMENT DISPLAY IN MOBILE APP

### 30. COMPLETED TOURNAMENTS

All app users must be able to view completed tournaments, including users who did not join them. Inside each game's Completed section, display tournament cards containing: tournament image, tournament title, Prize Pool, Per Kill Reward.

When a user clicks a completed tournament card, open the details page. Display: tournament image, Result Notice if available, results table.

Results table columns: Player Name, Kills, Position, Reward.

Only joined players must appear in the result table. Users who did not join the tournament can view the completed tournament and its results, but they must not appear in the joined-player result table.

## PART 6 — CUSTOMER SUPPORT PANEL

### 31. CUSTOMER SUPPORT LOGIN AND SEPARATE DOMAIN

Customer Support must have its own separate portal and domain. Use the existing Customer Support logo. Create a separate login page with: Username, Password, Sign In. Use the Arctic Glass design system.

### 32. CUSTOMER SUPPORT ACCOUNT CREATION

Admin can create multiple Customer Support accounts. Admin enters: Name, Username, Password. After creation, display the Customer Support Panel URL.

### 33. CUSTOMER SUPPORT DASHBOARD

Customer Support must have: Users, Notifications.

**Users.** Customer Support must be able to see and manage users using the same user-management functionality specified for Admin and Manager: view user list, search by username or mobile, view user information, ban user, unban user, add coins, deduct coins, change password, delete user.

**Notifications.** Customer Support must have the ability to send actual external push notifications using the existing notification infrastructure.

### 34. CUSTOMER SUPPORT ACTION LOGS

Add a section in the Main Admin Panel named "CS Logs". Record Customer Support actions, including: which Customer Support staff member performed the action, which user was affected, whether the user was banned or unbanned, whether coins were added or deducted, the amount of coins involved, other user-management actions performed, date and time of each action.

The Main Admin must be able to view these logs. Customer Support actions must be recorded against the correct staff account.

## PART 7 — WALLET RULES

### 35. TWO SEPARATE WALLETS

The mobile application has two different wallets.

**Deposit Wallet.** The following credits go into the Deposit Wallet: successful deposits, Redeem Code rewards, referral rewards, daily/weekly/monthly leaderboard rewards. Referral rewards remain locked until the referred user completes their first successful deposit.

**Withdrawal Wallet.** Tournament result rewards must be credited to the Withdrawal Wallet. This includes: position rewards, coin rewards from tournament results, per-kill rewards.

**Entry Fee Refunds.** When a tournament is cancelled, refund the entry fee to the exact wallet from which the original entry fee was deducted. Do not credit refunds to the wrong wallet.

## PART 8 — GLOBAL IMPLEMENTATION REQUIREMENTS

### 36. AUTHENTICATION AND STAFF SESSION RULES

* Each of the five portals must use its own separate login page and domain.
* Staff accounts are created by Main Admin.
* No public staff registration.
* Support multiple accounts for every staff role.
* Staff can access only their assigned role and game permissions.
* When Admin changes a staff member's password, all active sessions for that account must be invalidated.
* Disabled staff accounts must not be able to continue accessing their portals.

### 37. DATA AND FINANCIAL ACCURACY

* Use the existing database and backend wherever applicable.
* Preserve existing users and financial records.
* Do not create fake dashboard statistics.
* Use real backend data.
* Prevent duplicate wallet credits and refunds.
* Ensure wallet operations are accurate.
* Maintain the correct wallet source for entry fees and refunds.
* Do not credit tournament rewards to the Deposit Wallet; they belong in the Withdrawal Wallet.
* Do not credit leaderboard rewards to the Withdrawal Wallet; they belong in the Deposit Wallet.

### 38. STRICT PROJECT BOUNDARIES

The project must be developed according to the requirements written in this specification. Do not add: extra dashboard sections, extra user fields, extra tournament fields, extra login methods, extra payment methods not present in the existing integration, unrequested app features, unrequested staff roles, unrequested settings.

Do not change the specified wallet rules, tournament workflows, notification behavior or reward schedules. Do not invent missing business logic. If a required detail is not available in the existing project, identify it before implementing an assumption.

### 39. DEVELOPMENT WORKFLOW — VERY IMPORTANT

Before making changes:

1. Inspect the complete existing project.
2. Identify the existing mobile app.
3. Identify the existing backend and database.
4. Identify the existing Admin Panel.
5. Identify the existing payment gateway code.
6. Identify the existing push notification integration.
7. Identify the existing portal logos.
8. Identify existing authentication and staff-related code.

Then: build the new Main Admin Panel separately; build the four staff portals separately; configure separate domains/subdomains for all five portals; connect them to the existing backend and database where required; preserve existing mobile application functionality; verify the five login pages independently; verify that each portal displays only its assigned functionality; verify the actual deposit, withdrawal, tournament, wallet, notification and reward workflows.

**FINAL REQUIREMENT:** The final result must be five genuinely separate portals, not five sections inside one Admin Panel. The old Admin Panel UI must not be used as the foundation for the new Admin Panel. The new Main Admin Panel must have its own completely new white Arctic Glass design, with a Light/Dark theme option in Settings. The mobile application must remain intact except for the explicitly specified changes and integrations.

---

# ADDENDUM — 2026-12-19, assistant's own notes

This document is, point for point, almost identical to the "COMPLETE APP & ADMIN SYSTEM REBUILD" spec (Parts 1-14) already implemented and verified (994 tests) in an earlier session, and to the Arctic Glass visual spec already implemented and verified in the immediately preceding session. The five-portal separation this document repeatedly insists on (separate domains, separate login pages, separate dashboards, no role-switching UI, Staff Management section that only creates/manages accounts rather than embedding the other four portals' dashboards) is the same architecture already built: `Route::domain()`-bound route files per portal, independent Livewire login/dashboard components per portal, independent session cookies, and a Staff Management page that is account-management only. This needs fresh, concrete verification against this exact wording (not an assumption that past work covers it), including visual proof of each of the four staff portals' actual dashboards, which had not yet been shown to the user as of this spec's arrival (only the Main Admin panel and all 5 login *pages* had been screenshotted so far).

One requirement in this document is a genuine, material change from a prior explicit decision: **"The Admin Panel must support Light and Dark theme switching from Settings. White/Light must be the default theme."** (repeated 3 times in this document). An earlier session explicitly locked the design to a single fixed palette and removed the theme/mode picker entirely (migration `2026_12_16_133950_drop_theme_modes_from_staff_users_table.php`), and the Arctic Glass spec that followed it explicitly said a dark variant was "not mandatory" because theme-switching did not exist. This document reverses that: dark-mode switching is now explicitly requested, defaulting to light. This is real, net-new implementation work, not re-confirmation, and needs a dark-theme token set plus a working Settings toggle (and the toggle will need somewhere to persist per-admin, since the column that used to hold it was dropped).
