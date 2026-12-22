# Respect – design system

**Who it is for.** Garment-factory workers (and their supervisors) in Bangladesh, India, Sri Lanka, Vietnam, Cambodia,
China and Pakistan: from people who read little to office-literate staff; mostly budget Android phones, bright light,
one-handed, short sessions, often a second language on screen.
**Its jobs.** (1) Receive what the factory needs you to know and learn. (2) Speak up safely about a problem.
(3) Say how you feel at work.

## Principles

1. **Understood without reading.** Every action has a colour + icon + short word. Never colour alone, never text alone.
2. **One thing per screen.** Quizzes and surveys show one question at a time. Forms ask one group of things at a time.
3. **Big, forgiving targets.** ≥ 48 dp touch targets, primary buttons 56 dp, generous spacing, nothing tiny or hidden.
4. **Always say what is happening.** Loading shows the shape of what is coming (skeletons), success is celebrated once,
   errors say what happened and what to do, empty screens invite an action.
5. **Safe and dignified.** Calm colours, no alarm-red except for grievances/errors, privacy stated in plain words.
6. **One memorable thing: the running stitch.** A dashed "thread" line is the app's signature: section dividers,
   progress through quizzes/steps, the "done" moment. Nothing else is decorative.
7. **Works for everyone.** Honour the phone's font size, ≥ 4.5:1 contrast, screen-reader labels, reduce-motion, RTL.

## Tokens (`src/theme/index.ts`)

| Role | Name | Value |
|---|---|---|
| Brand | `primary` (denim blue) | `#1A5FD0` (soft `#E4EDFC`, dark `#144AA6`) |
| Brand | `accent` (thread red) | `#D32F3C` (soft `#FCE8EA`) – grievances, urgency, unread |
| Canvas | `canvas` (mint) | `#EAF5F1` – app background; `surface` white; `surfaceSunken` `#F1F6F4` |
| Ink | `text` / `textMuted` / `textSubtle` | `#172033` / `#56627A` / `#8A94A8` (subtle = decoration only) |
| Status | success / warning / danger | `#1E8E5A` / `#B26A00` / `#C62828` (each with a `*Soft` tint) |
| Feature colours | notice / tips / training / grievance / quiz / survey | `#E0522D` / `#12904A` / `#1F4FB8` / `#D32F3C` / `#B86E00` / `#0B8794` |

Type (system font, sentence case, no all-caps): display 28/34 bold · title 22/28 bold · heading 18/24 semibold ·
body 16/24 · label 14/20 medium · caption 13/18. Line lengths < 70 chars (the screen is narrow anyway).
Radii: controls 14, rows 16, tiles & hero 22, pills 999. Spacing: 4-pt grid (4, 8, 12, 16, 24, 32).
Elevation: almost none – rows and inputs use a 1 px border; only the hero call-to-action and floating buttons lift.

## Motion (sparing, never required to understand)

Press feedback (spring to 0.97) and haptic tick on primary actions; skeleton pulse while loading; **one** orchestrated
moment on success (the check draws, the stitch completes). Everything honours reduce-motion.

## Components (`src/components/ui`)

`AppText` · `Button` · `PressableScale` · `IconBadge` · `Badge`/`NewChip` · `Avatar` · `FeedCard` (list row) ·
`Skeleton`/`FeedSkeleton` · `StitchLine`/`StitchProgress` · `TextField` · `Banner` · `EmptyState`/`ErrorState` ·
`SuccessMark` · `LanguageChip` · `ScreenBackground` · `SectionTitle`.

Navigation chrome: `src/navigation/FloatingTabBar.tsx` is the floating bottom bar (rounded, lifted, inset from the screen edges;
filled pill on the active tab, text labels always visible, badges, hides while the keyboard is open).

Never hand-roll a button, text style, colour or shadow in a screen – use the kit and tokens.

## Voice

Plain verbs, sentence case, short. Name things as the worker does ("Tell us about a problem", not "Create ticket").
A button says exactly what happens ("Send", "Next", "Try again") and the confirmation uses the same word ("Sent").
Errors never apologise and are never vague: say what happened and the fix. Empty states are invitations.

## Light and dark

The app has a light and a dark scheme. Settings → Appearance lets the person pick Light, Dark, or Match
device (the default); the choice is saved and applies at once.

- `colors` and `feature` (in `src/theme`) always return the value for the scheme in use, so read them
  at render time as before. **Never read them in a module-level constant**: a constant is fixed at import
  and will not change. Use a function, or `lazyStyles`.
- Style sheets that use tokens are written `lazyStyles(() => StyleSheet.create({ ... }))`. They are built
  once per scheme.
- Switching scheme remounts the screens (`ThemeRemount`) so every sheet is read again. The navigator
  keeps its place, so the person stays on the same screen.
- `colors.white` is white in both schemes: use it for text and icons on a saturated fill or a photo.
  `colors.surface` is the card colour (dark in the dark scheme), so it is not for ink on a fill.
- Pictures drawn on white (such as the grievance topic icons) sit on `colors.white`. Photos are never
  inverted. Rich text from the dashboard goes through `readableInk`, which swaps an author's colour that
  would not read on the card (black on dark, or ink on a highlighter).
- The light landscape behind the login screens sits under a dark veil in the dark scheme.
- Check any new screen in both schemes before shipping.
