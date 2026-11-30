# Supplied icon artwork — manifest

Every colourful icon in the app is the product owner's supplied artwork, cut out of the
supplied sheets by `mobile/scripts/extract-alpha-icons.py` (the method is documented at
the top of that script). Nothing here is redrawn or generated. The app loads them only
through `<Artwork name="…">` (`src/theme/artwork.tsx`), which keeps each image at its
own aspect ratio so nothing is stretched or clipped. The coin stays `assets/coin.png`
via `<CoinAsset>`.

Sources:

* **Sheets** — `11.png`, `12.png`, `13.png` from the first ZIP (transparent PNGs, 3464 px).
* **Photo** — `photo_2026-10-23_21-20-56.jpg` from the second ZIP (black background):
  used only for the five icons that appear nowhere else.
* **Icons** — `Trophy, Skull, and Wallet Icons.png` from the third ZIP (white background): the
  three tournament-metric icons, cut out by `mobile/scripts/extract-metric-icons.py` (only the
  white background is removed). This artwork carries no text, so the app draws "Prize Pool" /
  "Per Kill" / "Entry Fee" itself (`TournamentMetric.tsx`) rather than showing baked-in words.

| File | `Artwork` name | Size (px) | Source | Used for |
|---|---|---|---|---|
| `icons/profile.png` | `profile` | 192×188 | Sheets — person | Profile › My Profile |
| `icons/wallet.png` | `wallet` | 188×192 | Sheets — wallet with coins | Profile › Wallet |
| `icons/bell.png` | `bell` | 152×155 | Photo — yellow bell without a dot | Home header bell (the red unread dot is drawn by the app from the real unread count), Profile › Notifications |
| `icons/redeem.png` | `redeem` | 192×166 | Sheets — blue crown ticket | Profile › Redeem Code; the ticket on free-tournament ticket progress |
| `icons/settings.png` | `settings` | 192×190 | Sheets — gear | Profile › Settings |
| `icons/terms.png` | `terms` | 192×188 | Sheets — document, shield and lock | Profile › Terms and privacy |
| `icons/support.png` | `support` | 179×192 | Sheets — headset agent | Profile › Customer Support |
| `icons/ads-earning.png` | `adsEarning` | 192×161 | Sheets — video, coins and megaphone | Profile › Ads Earning |
| `icons/matches.png` | `matches` | 187×192 | Sheets — crossed swords | Profile › Total Matches |
| `icons/logout.png` | `logout` | 192×187 | Sheets — red logout | Profile › Log out |
| `icons/deposit.png` | `deposit` | 256×255 | Supplied two-icon image — purple money-chest with a coin and a looping green down-arrow | Deposit (green) buttons |
| `icons/withdraw.png` | `withdraw` | 256×249 | Same image — the same chest with a coin and a red up-arrow | Withdraw (red) buttons |
| `icons/calendar.png` | `calendar` | 165×144 | Photo — calendar without a clock | Tournament start time (cards and details) |
| `icons/medal-1.png` | `medal1` | 256×232 | Sheets — gold medal | Leaderboard and results rank 1 |
| `icons/medal-2.png` | `medal2` | 256×232 | Sheets — silver medal | Rank 2 |
| `icons/medal-3.png` | `medal3` | 256×236 | Sheets — bronze medal | Rank 3 (ranks 4–100 show `#4` … `#100`) |
| `icons/mode-solo.png` | `modeSolo` | 148×133 | Photo — Solo | Tournament mode chip |
| `icons/mode-duo.png` | `modeDuo` | 171×141 | Photo — Duo | Tournament mode chip |
| `icons/mode-squad.png` | `modeSquad` | 182×147 | Photo — Squad | Tournament mode chip |
| `icons/prize-pool.png` | `prizePool` | 256×242 | Supplied two-icon image — gold trophy and crown over a chest of diamonds and coins | Tournament card and details: prize pool, with "Prize Pool" and the amount drawn below it |
| `icons/per-kill.png` | `perKill` | 226×256 | Same image — the red-eyed cracked skull badge | Tournament card and details: per-kill reward, with "Per Kill" and the amount |
| `status/ongoing.png` | `statusOngoing` | 332×340 | Pennant Status Banners sheet — the red ONGOING banner (phone icon), cropped from the sheet | Home status card (the card also writes the word and the count as real text) |
| `status/upcoming.png` | `statusUpcoming` | 324×340 | Same sheet — the blue UPCOMING banner (calendar and clock) | Home status card |
| `status/completed.png` | `statusCompleted` | 336×340 | Same sheet — the gold COMPLETED banner (trophy with laurels) | Home status card |
| `nav/home.png` | `navHome` | 144×132 | Sheets — home | Bottom navigation |
| `nav/leaderboard.png` | `navLeaderboard` | 144×138 | Sheets — leaderboard | Bottom navigation |
| `nav/profile.png` | `navProfile` | 127×144 | Sheets — profile | Bottom navigation |

All files are RGBA PNGs with real transparency. To regenerate them from the originals:

```
python3 -I mobile/scripts/extract-alpha-icons.py <folder with 11.png 12.png 13.png> <photo .jpg> mobile/assets
python3 -I mobile/scripts/extract-metric-icons.py "<Trophy, Skull, and Wallet Icons.png>" mobile/assets
python3 -I mobile/scripts/extract-metric-icons-v2.py <the supplied two-icon image> mobile/assets
python3 -I mobile/scripts/extract-metric-icons-v2.py <the supplied two-icon image> mobile/assets icons/deposit.png icons/withdraw.png
```

`extract-metric-icons-v2.py` is a general two-icon splitter (left output, right output as
optional 3rd/4th arguments, defaulting to the `per-kill`/`prize-pool` pair): it replaced
`prize-pool.png` and `per-kill.png` first (the `extract-metric-icons.py` pair above is kept
only for history — its source sheet is no longer what those two files come from), then
`deposit.png` and `withdraw.png` the same way. Both sources already carry real alpha
transparency, so the script only splits the two icons at the transparent gap between them and
trims each to its own content, with no background to remove.

The contact sheets and source images themselves are never shipped or shown in the app.
