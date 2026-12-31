# Changelog

**Current version 15.96**

## 2026-12-31

### Behind the scenes

- **15.96** · Write the reading side of the new chat
- **15.95** · Tell the new chat what to listen to
- **15.94** · Let preview accounts see the new chat list
- **15.93** · Write the new chat list and its routes
- **15.92** · Give the pages of the chats a mount point for the new list, not yet drawn
- **15.91** · Take the comments out of the new kit pieces
- **15.90** · Add the chat list's pieces to the kit of the new runtime
- **15.89** · Share the list's live updates, paging and scroll rules with the new runtime
- **15.88** · Draw the account menu, the reminder card and the upload date with the new runtime
- **15.87** · Add the avatar, status, menu and drawer pieces to the kit of the new runtime
- **15.86** · Share the list drawer opener and the status timer with the new runtime
- **15.85** · Add a sign-out form to the kit of the new runtime
- **15.84** · Move the reminder notification into a module both stacks use
- **15.83** · Let a write of a new screen say that nobody asked for it
- **15.82** · Export the kit of the new runtime and a lookup for slot components
- **15.81** · Give the application's new screens the router of the page
- **15.80** · Let a router move under open windows and menus
- **15.79** · Tell a member's other pages when they set a PIN on a chat
- **15.77** · Keep the new list's depth only when it matches the search and list the session holds
- **15.76** · Keep how far the new chat list is read, where the old list keeps it
- **15.75** · Open a group invite card and take the session hand-offs for the new screens
- **15.74** · Save a file of a chat through a plain link for the new chat
- **15.73** · Answer who reacted, who read, whom to offer and the next unread chat for the new chat
- **15.72** · Register the account's new screens wherever the new chats are drawn, and trim tomorrow's reminders
- **15.71** · Load the application's new entry where one of its screens is drawn
- **15.70** · Build the application's own new screens against the runtime of the page
- **15.69** · Answer the account menu and the reminder card for their new screens
- **15.68** · Move the account menu's and the occasion card's reads into services
- **15.67** · Keep repeated reactions and list choices from turning back, and two smaller points
- **15.65** · Enter a chat PIN, keep the chat open and keep the list's choice from the new screens
- **15.64** · Take the writes about a chat and its list row from the new screens
- **15.63** · Send, react, pin, mark, edit and delete messages from the new chat
- **15.62** · Take the files of the new composer through an upload endpoint
- **15.61** · Move the read mark, hand-offs, action limits and repeatable toggles out of the components

### Chats

- **15.78** · A new group photo now shows up by itself in an open chat and in the chat list

### Security

- **15.66** · The server is now better protected against altered requests sent from a browser

## 2026-12-30

### Behind the scenes

- **15.60** · Move the browser's occasion notices into the service
- **15.59** · Keep the list's search, chosen list and depth through one service
- **15.58** · Move the setting, changing and removing of a chat PIN into an action
- **15.57** · Wait out a busy database or a missing log instead of stopping
- **15.56** · Move the opening of a chat behind its PIN into an action
- **15.55** · Move the locking of a chat into an action
- **15.54** · Clear, delete and leave a listed chat with the open chat's actions
- **15.53** · Move the adding of a listed chat to a list into an action
- **15.52** · Move the archiving of a listed chat into an action
- **15.51** · Move the marking of a listed chat into an action
- **15.50** · Mute a listed chat through the mute action
- **15.49** · Move the forwarding of messages into an action
- **15.48** · Move the opening of a chat from a message into an action
- **15.47** · Move the answering of a message request into an action
- **15.46** · Move what opening a chat writes into an action
- **15.45** · Move the leaving of a group from the open chat into an action
- **15.44** · Move the clearing and deleting of the open chat into an action
- **15.43** · Move the muting of the open chat into an action
- **15.42** · Move the saving of the quick reaction into an action
- **15.41** · Move the marking of messages that need a reply into an action
- **15.40** · Move the marking of important messages into an action
- **15.39** · Move pinning and unpinning into an action
- **15.38** · Move the reacting to a message into its action
- **15.37** · Move the guards and the announcing of a delete into its action
- **15.36** · Move the heart into its own action
- **15.35** · Move the sending of recordings into an action
- **15.34** · Move the sending of the composer into an action
- **15.33** · Move the storing of a send into an action
- **15.32** · Move the announcing of a sent message into its action
- **15.31** · Move message splitting and the draft questions out of the composer

## 2026-12-29

### Behind the scenes

- **15.30** · Move the editing of a message into an action
- **15.29** · Move the guards of a write into the posting service
- **15.28** · Move the choice of a reply and its quote into an action
- **15.27** · Move the note of an unsent draft into an action
- **15.26** · Send ids in a chat row only where the the software underneath row has them
- **15.25** · The explanatory files for developers are no longer published, only this list of changes
- **15.23** · The chat list does a little less work each time it checks for new messages
- **15.22** · The new chat screen, not yet switched on, has more room to keep a busy chat up to date
- **15.21** · The new chat list, not yet switched on, now keeps the exact times of messages as private as the current list does
- **12.27** · Updates of the web site became more reliable and better checked, and private settings and working folders are kept out of the published code
- **12.26** · The inner workings of messages, groups, invite links, secret chats, sign-in and administration were reorganised so that each rule lives in one place, without changing how you use them
- **12.25** · Unused leftovers and stray notes were removed, fixed choices and visual styles were tidied, and files needed only by the makers are kept out of the released program

### Hosting

- **15.24** · Automatic updates of the web site send only checked changes, and one that was cut off is noticed and put right
- **15.20** · When an automatic update fails and leaves the web site down, it is tried again straight away
- **15.19** · Prepared automatic updating of the online site after every five changes, which runs only after all checks pass
- **12.53** · A logo or icon uploaded in the administration now shows on the online site
- **12.52** · A clearing of the web hosting that was cut off half way can now be finished by the next update
- **12.51** · An update no longer waits for a timed job that is not really running
- **12.50** · When the web hosting account is full, the update now says so correctly and leaves nothing half made
- **12.49** · While the web site is being updated, visitors now see a short Updating notice from the first moment
- **12.48** · Each online update now clears the web hosting and uploads everything afresh from the owner's computer, so nothing added or changed on the online site since the last update is kept, such as accounts, messages, files or a new password
- **12.47** · A hosting account filled up by a broken update can now be freed again
- **12.46** · The web site can now send its emails through a proper mail account
- **12.45** · Wrong or half-filled mail settings are now noticed before the web site is updated
- **12.44** · If an update of the web site stops before it has changed anything, the site now stays open
- **12.43** · Leftovers of unfinished updates are now cleared from the web hosting
- **12.42** · The program now runs on simple web hosting where no commands can be typed: the hosting control panel starts the timed jobs every minute
- **12.41** · Timed jobs, such as removing disappearing messages and archiving quiet chats for people who chose that, now run on the web hosting by themselves
- **12.40** · A daily timed job can no longer be skipped or run twice when the web hosting is slow
- **12.39** · The site's security certificate can still be renewed on the web hosting
- **12.38** · The program can now be put on ordinary web hosting in one step, which also offers the Android app there for download
- **12.37** · Each new version is checked and installed in a practice run before it is sent to the web hosting
- **12.36** · A repeated step of an online update can no longer put an empty set of accounts and messages in place of the real one
- **12.35** · An online update refuses to clear a hosting account that does not belong to this site, or that holds other websites, mail or backups
- **12.34** · The accounts and data of the owner's computer are taken to the web hosting as they are
- **12.33** · Pages you already have open and the phone app can load the previous version for 14 days after the program is rebuilt, but not after an online update that clears the web hosting
- **12.32** · Upgrade: the chat needs PHP 8.5 or newer and no longer installs on PHP 8.2, 8.3 or 8.4
- **12.31** · Upgrade: version 4.4.14 or newer of the screen software the chat is built on is now required
- **12.30** · Upgrade: run the new database update before the new version serves visitors, then publish the program files again, so that each send is stored only once
- **12.29** · Upgrade: if you changed the message box or forwarding screens, copy them again so that the like button and the Enter key are protected too
- **12.28** · Upgrade: copy your changed chat and chat list screens and the program files again, so that they update without live delivery

### Chats

- **15.18** · Without a live connection, you now see who is typing in a chat window that is open beside the one you are working in
- **15.17** · A late answer from an earlier check no longer wipes a typing note that had just appeared
- **15.16** · With several tabs open, a new message is now reported as delivered by one of them instead of by each
- **15.15** · You now see when someone is typing or recording, in the chat and in the chat list, even without a live connection
- **15.14** · Without a live connection, messages are now also marked as delivered
- **15.13** · A first message from someone new now appears while you have message requests open, even without a live connection
- **15.12** · When a file cannot be forwarded, the forward window now says why instead of doing nothing
- **15.11** · The forward window then stays open, with the chats that did not get the messages still selected
- **15.10** · Opening a secret chat the ordinary way now takes you to its own page, where you can write
- **15.09** · A message, file, recording, heart, forwarded message or invite link is now sent only once, even after a double tap, a second tab, a reload or when the server's answer gets lost
- **15.08** · A message that did go out is no longer reported as a failed upload
- **15.07** · A saved unsent text is no longer treated as sent just because another message has the same words
- **15.06** · In secret chats, what you type while a message is still being sent is now kept
- **15.05** · In the forward window, pressing Enter while it is sending does nothing, and the window starts fresh afterwards
- **15.04** · When two different messages are sent at almost the same moment, neither of them gets lost any more
- **15.03** · If a message got no answer and you type the same text again, it is now sent instead of being silently dropped
- **15.02** · The caption of a sent photo no longer stays behind in the message box
- **15.01** · Unsent text that comes back to the message box when you return to a chat no longer makes a second copy of a message that had already gone out
- **15.00** · In a secret chat, trying a message again after no answer came no longer makes a second copy just because you cancelled or chose the reply again in between
- **14.99** · New text you type while an earlier message is being confirmed is no longer wiped from the message box
- **14.98** · Replying to a different quoted part of the same message is now sent as a new message instead of being taken for a copy
- **14.97** · When the live connection drops or stops delivering, open chats, the chat list and message requests now catch up by themselves
- **14.96** · Your own messages, and messages you delete just for yourself, now also update in your other tabs and devices
- **14.95** · If you are at the end of a chat and have fallen far behind, the latest messages now load at once
- **14.94** · A change to an older message far up in a chat now shows without reloading the page
- **14.93** · Without a live connection, an open chat now checks for new messages and read ticks by itself every few seconds, so you no longer need to reload the page
- **14.92** · Messages that arrive this way are marked as read only while you are really looking at the chat
- **14.91** · If the service that delivers messages instantly stops answering, sending now waits about 3 seconds at most instead of hanging
- **14.90** · A problem with instant delivery no longer makes sending or other actions fail with an error
- **14.89** · Messages no longer blink when you return to a chat with the Back button
- **14.88** · The three-dot menu of a message now opens on top of everything, including the date labels
- **14.87** · The message menu is no longer cut off at the edges: it moves to stay on the screen and can be scrolled if it is long
- **14.86** · An open message menu no longer closes by itself when the chat updates
- **14.85** · If you are not allowed to write in a chat, pinning a message for everyone no longer adds a line about it in your name
- **14.84** · Others are now told about a change to pinned messages only after it has been saved
- **14.83** · In secret chats, the Reply and Delete buttons are now hidden where replying or deleting is switched off
- **14.82** · In secret chats, automatic notices such as the line about a pinned message can no longer be replied to or deleted
- **14.81** · In secret group chats, you can no longer reply to a message sent before you joined
- **14.80** · A chat with a message request still waiting for an answer can no longer be cleared or deleted
- **14.79** · The Clear and Delete buttons are now hidden where they would be refused for that reason
- **14.78** · When forwarding to someone is refused, no new chat or message request is left behind
- **14.77** · The text field in the forwarding window now has proper space around what you type

### Chat list

- **14.76** · The date the running version was uploaded now shows at the foot of the chat list too
- **14.75** · Without a live connection, the chat list now updates by itself too
- **14.74** · Without a live connection, the unread number on a chat also goes down when an unread message is deleted
- **14.73** · The contact list editor now has a Cancel button
- **14.72** · Groups that nobody has written in yet now appear in contact lists
- **14.71** · Deleting a chat no longer leaves an Archive button behind above the chat list
- **14.70** · Saving a contact list no longer loses what you were searching for and had ticked in it
- **14.69** · Removing a ticked group or person from a contact list now clears the tick as well
- **14.68** · Merging contact lists now keeps the one shown first, so lists are never merged into one that is about to be removed
- **14.67** · The icon of a contact list can now only be a real emoji from the emoji picker

### Groups

- **14.66** · Whoever runs the chat can give single groups a smaller member limit, which invite links, join requests and adding members all respect
- **14.65** · The join page of a full group now says it is full and no longer offers Join, also when the limit was set just for that group
- **14.64** · Adding members now counts against that group's own limit, so you can no longer pick people who are then refused
- **14.63** · Starting a new group from a contact list now begins with the people of that list already chosen
- **14.62** · After a contact list is changed, New group starts fresh instead of showing the people it had before
- **14.61** · Public groups can now be found and joined from New chat. The join page asks for the same things as an invite link, such as a password, accepting the rules or approval
- **14.60** · A full public group now says it is full instead of offering Join and then refusing
- **14.59** · Extra invite links of a group can now be edited (name, expiry date and joining limit) while the link stays the same. The main link and ended links cannot be changed
- **14.58** · Sending a group's invite link by message now follows the same rules as writing to someone, so it only reaches people you are allowed to write to
- **14.57** · People who cannot receive an invite link are counted as skipped, and no new chat or message request is left behind for them
- **14.56** · Tapping an item in a secret chat's details now opens it
- **14.55** · Starting a new group from a contact list now shows the new group window on top instead of hidden underneath

### Media and files

- **14.54** · Where the server cannot process video and sound, the voice and video recording buttons are now switched off and say why
- **14.53** · On such a server, video and sound files are left out when you pick, drop or paste files, instead of being refused later
- **14.52** · Uploading a video or recording to such a server now gets a clear refusal instead of ending in an error
- **14.51** · Someone sending many very large pictures no longer makes everyone else wait for all of them
- **14.50** · Uploads are now refused when storage space is nearly used up, so that the service keeps working
- **14.49** · Each account can now add up to 1 GB of files in a day and keep up to 5 GB of files in its messages, and forwarded files count too
- **14.48** · Very large pictures are now processed one at a time
- **14.47** · The largest picture that can be processed is now about 52 megapixels, which still covers 50-megapixel phone photos
- **14.46** · A received file is now shown and saved under a name whose ending matches what the file really contains

### Search

- **14.45** · New chat now finds groups as well as people, on separate People and Groups tabs that show the number of results
- **14.44** · A group you already belong to now opens straight from the search
- **14.43** · In the New chat window the search box stays in place while results change, and only the results scroll
- **14.42** · A name you type in full is listed first, then names that begin with it, so the right person or group is no longer left out of the results
- **14.41** · Searching files and cases in the administration, which are found by number only, now shows nothing for other text instead of everything
- **14.40** · Administration search shows the email address, clearly labelled, when it was the address and not the name that matched

### Notifications

- **14.39** · Without a live connection, a new message now makes its sound even when you are in another tab or window
- **14.38** · While you read one chat, a new message in another chat now makes a sound too
- **14.37** · When you come back to the page, it now sounds for messages that arrived while you were away
- **14.36** · There is no sound for a message you have already seen in another tab
- **14.35** · Several open tabs sound only once for a message, and your mute and notification settings are respected
- **14.34** · Emails to an address that has not been confirmed yet no longer greet you by the account name
- **14.33** · You now get an email when your password is changed
- **14.32** · You now get an email when two-factor sign-in is turned on or off
- **14.31** · Staff members now get an email about every new device that signs in to their account

### Privacy

- **14.30** · You can now stop others from seeing that you are typing without a live connection too
- **14.29** · Typing is shown only for chats you are still allowed to see, and for chats locked with a PIN only once you have unlocked them
- **14.28** · Private groups you are not in, and encrypted, banned, deleted, hidden, archived or restricted groups, never appear in the search
- **14.27** · A group locked with a PIN appears in the search marked as locked and without its number of members
- **14.26** · The automatic checks for news respect your privacy choices: switched-off read receipts, message requests not yet accepted, blocks and hidden messages stay private
- **14.25** · Other people in a chat no longer receive the times when you cleared, deleted, left or last used it
- **14.24** · A chat locked with a PIN now keeps its group windows closed, such as members, invite links, join requests, permissions, rules and password, until you unlock it
- **14.23** · Marking chats as read now leaves a locked chat unread, so its senders are not told that you saw it
- **14.22** · Nothing can be forwarded or sent as an invite link into a locked chat
- **14.21** · The chat PIN window now has a Back button, so you can leave it without closing everything

### Security

- **14.20** · After you sign out, you stay signed out even if an open page was still checking for news
- **14.19** · The sign-in details of the mail account are hidden in the messages shown during an update
- **14.18** · An online update no longer brings back a sign-in that was ended while that same update was running
- **14.17** · Searches in New chat are limited in how often they can be repeated, which protects against misuse
- **14.16** · The site now opens only at its own web address
- **14.15** · On the web hosting, files that people upload can never be run as programs
- **14.14** · The chat is now protected by the newest security update of the software its screens are built with
- **14.13** · Messages can now be written into a secret chat only from its own screen, which makes sure they are encrypted
- **14.12** · Limits on repeated actions are now counted separately, so for example opening files no longer uses up the limit for confirming your email or appealing a restriction
- **14.11** · A refused sign-in does not reveal whether an email address has an account
- **14.10** · The number of registration attempts from one internet connection is now also limited per day
- **14.09** · Only the Android app itself can now switch its app lock on or off
- **14.08** · In Nearby, a phone you have not accepted now gets only a short time before its connection is closed
- **14.07** · If you forget a chat PIN and then type your account password wrongly, the waiting time now grows with repeated mistakes, just as at sign-in
- **14.06** · Error records kept by the service no longer contain personal details such as email addresses
- **14.05** · Invite pages can now be opened only a limited number of times a minute from one internet connection
- **14.04** · The service no longer announces which version of its underlying software it runs
- **14.03** · Each two-factor sign-in code now works only once, even if it is sent twice at the same moment
- **14.02** · After you pass the two-factor step, you continue with a fresh, protected sign-in
- **14.01** · After a password change, no browser is treated as already known to your account
- **14.00** · A password change now also throws away a two-factor setup that was started but not finished
- **13.99** · File names are now shown as they really are, with invisible characters removed
- **13.98** · Other files stay protected while the length of a sound or video is worked out
- **13.97** · Instant updates are now delivered only to connections that the service itself has approved

### Accounts and sign-in

- **13.96** · Where staff are signed out after a time without activity, this now works even when a chat is left open
- **13.95** · Typing now counts as activity, so staff are not signed out while writing
- **13.94** · Pictures, voice messages and other things an open page fetches by itself no longer count as activity
- **13.93** · After you have been signed out, an open secret chat reloads and your online status is no longer updated
- **13.92** · Answering an alert about a new sign-in no longer reloads the page, and a short notice confirms your answer
- **13.91** · Very common passwords, and passwords made of one character repeated, are now refused
- **13.90** · Account names can no longer contain web links or hidden characters
- **13.89** · When staying signed in is switched off for the service, ticking Remember me no longer has any effect
- **13.88** · Automatic sign-out after a period of inactivity now also applies when you were signed back in by Remember me
- **13.87** · Administrator email addresses now always have to be confirmed, even when confirmation is switched off
- **13.86** · Turning on two-factor sign-in now asks for your password first
- **13.85** · Two-factor sign-in can now be set up only after your email address is confirmed

### Profile

- **13.84** · A saved quick status can now be changed or saved as a new one, without changing the status you are showing
- **13.83** · The same text now appears only once among your recent statuses, so picking it no longer removes your emoji by surprise
- **13.82** · A quick status without an emoji no longer looks as if it had one
- **13.81** · Picking a different status no longer gives it the end time of the one you had before
- **13.80** · Your quick statuses are never dropped to make room for others; when your 20 places are full, you are asked to remove one first
- **13.79** · A status made only of invisible characters is now refused
- **13.78** · In the status window the ready choices now sit beside the form on a wide screen; on a narrow screen they are in one column, and picking one scrolls to the form
- **13.77** · Your status emoji can now only be a real emoji from the emoji picker
- **13.76** · Pasting text into the status emoji box replaces the emoji only when the pasted text is exactly one such emoji
- **13.75** · Pasting a very long text into the status emoji box no longer cuts it short or causes an error; it is simply refused
- **13.74** · A message about a problem with the status emoji you are saving is no longer hidden by mistake
- **13.73** · Setting a status now shows a notice that confirms it and says until when it lasts
- **13.72** · After you set a status you are taken back to your chat list, also when you opened it from the settings; a window where you have unsaved typing stays open
- **13.71** · Saving a quick status now moves to the top of the window and tells you it was saved
- **13.70** · Clearing your status, removing a quick or recent status and bringing back the ready-made ones are each confirmed with a notice
- **13.69** · A person's details are now shown as neatly lined-up rows, grouped into cards with headings, so they are easier to read

### Settings

- **13.68** · Changing another setting no longer resets your quick reaction
- **13.67** · Renaming a device in Settings now has a Cancel button

### Interface

- **13.66** · Sign-in, registration, password and rules pages, Settings and the administration now show at the bottom when the running version was uploaded, in your own time zone
- **13.65** · Icons on buttons without text, and in the small picture boxes beside list entries, now sit exactly in the middle instead of slightly to one side
- **13.64** · The emoji picker now follows the light or dark look of the page instead of your device's setting
- **13.63** · The list of skin tones now covers the emoji behind it instead of mixing with them
- **13.62** · On short screens the list of skin tones now fits inside the emoji picker
- **13.61** · Status, chat PIN, group password, age limit, countries, rules, ownership, important messages, shared media and secret chat details now open in windows that use the whole screen
- **13.60** · Back now closes one thing at a time: a question, the photo viewer or the emoji picker lying over a window goes first, and only then the window itself
- **13.59** · The back arrow on group member pages is now clearly visible in the dark theme
- **13.58** · Turning notifications back on, or unarchiving, for all chats of a contact list now says that the whole list changed, not just one chat
- **13.57** · Saving, changing or removing something is now confirmed by a short notice, in settings, profile, privacy, chats, contact lists, messages, groups, devices, language, appearance and administration. It replaces the small lines that used to appear inside the page
- **13.56** · Short notices now appear in one tidy stack at the top of the screen, on top of any open window
- **13.55** · A notice can show a small picture, such as your status emoji
- **13.54** · A thin line on each notice shows how much longer it will stay
- **13.53** · You can swipe a notice away to close it
- **13.52** · A notice waits while you hold or point at it, so you have time to read it
- **13.51** · No more than three notices are on screen at once
- **13.50** · Warnings and errors now stay on screen longer than ordinary notices
- **13.49** · A notice stays with you even if the page reloads or changes right after it appears
- **13.48** · The windows for finding people now keep a steady size, so they no longer scroll just because nobody was found
- **13.47** · The note saying that nobody was found is now centred, and becomes smaller when there is little room, for example above the on-screen keyboard

### Phones

- **13.46** · On an iPhone, the message box of a secret chat now stays clear of the bar at the bottom of the screen
- **13.45** · On an iPhone, there is no longer an empty gap between a text box and the keyboard while you type
- **13.44** · On a phone, each detail on an administration card now has the icon of its column
- **13.43** · On a phone, the choices of where an announcement goes now move onto new lines instead of losing their icons
- **13.42** · On an iPhone, the New chat window now ends above the keyboard, so the last results are not hidden
- **13.41** · The summary figures in the administration now fit on a phone screen
- **13.40** · On a phone, long values and dates of an entry in the administration are shown in full width, with their label in front
- **13.39** · On a phone, the last seen line now fits in the chat header
- **13.38** · On a phone, the status window opened from the settings or your profile now has a way back
- **13.37** · The phone's Back button no longer closes the whole contact lists window while you are filling in a list
- **13.36** · On a phone, the windows for finding people now fill the whole screen, for example when starting a chat or group, forwarding, sending an invite link or looking through group members

### Android app

- **13.35** · While the web site is being updated, the Android app now waits instead of warning that the site is not the real one
- **13.34** · Released version 1.14 of the Android app, set up for the public server
- **13.33** · Released version 1.13 of the Android app, which brings the newest app fixes and connects to the server at its current address again
- **13.32** · After an update, the Android app for a public server replaces an old saved address it can no longer use with the right one by itself
- **13.31** · The Android app keeps connecting when the server's security certificate is renewed
- **13.30** · While the app lock is on, message notifications only say that a new message arrived, with no chat name, sender, text or picture
- **13.29** · The app lock shortcut now says whether it is about to turn the lock on or off
- **13.28** · In Nearby, the chat between phones without internet, one phone can now have only a few requests waiting, and the phones you picked keep their place in the list

### Accessibility

- **13.27** · In the settings window of the chat list, people using the keyboard no longer lose their place after pressing Try again
- **13.26** · The outline that shows where you are when using the keyboard is no longer clipped on folding sections in the administration
- **13.25** · With a keyboard, you can now move through a message's menu using the arrow, Home and End keys
- **13.24** · The photo viewer opened over a window can still be read aloud by screen readers
- **13.23** · After closing a window that you opened from the account menu, the keyboard now returns to that menu

### Languages

- **13.22** · The hints about a group password now say that everyone who joins on their own must enter it, not only people with an invite link, in every language
- **13.21** · The members heading is now worded correctly in Russian
- **13.20** · The message shown when a chosen value is not allowed is now translated into every language
- **13.19** · In Russian, the words for your account and for two-factor sign-in are now used more consistently
- **13.18** · In Russian, the choices for how long a status lasts now read more naturally
- **13.17** · The greeting and closing words in emails from the service are now in your language instead of always English
- **13.16** · Messages about password strength and an invalid time zone are now translated in every language instead of showing in English
- **13.15** · Turkish wording is corrected for skin tones, the emoji picker help and sentences that include a name or number
- **13.14** · German now addresses you the same informal way everywhere instead of mixing two styles
- **13.13** · The names of emoji groups are corrected in Russian and French

### Speed

- **13.12** · Without a live connection, new messages now arrive sooner: in the first ten quiet minutes an open chat checks at least every 8 seconds and the chat list every 16
- **13.11** · Sending a message is quicker on a server without a live connection
- **13.10** · Your online status is saved far less often, so many open pages put much less load on the server
- **13.09** · Large administration lists load faster
- **13.08** · Actions on many entries finish without waiting for all their emails, which are sent right afterwards
- **13.07** · Messages are now on screen the moment a chat opens, without the short wait and fade-in
- **13.06** · Showing who is online, statuses and the secret chat list now asks less of the server
- **13.05** · Creating a group and opening the details of a private chat now take less work too
- **13.04** · When a new message arrives while you are reading older ones, the messages on your screen are no longer redrawn
- **13.03** · Chats are now drawn faster, because messages already shown are reused and the repeated parts of message menus are prepared only once
- **13.02** · After a message is sent, received, edited or deleted, only the rows of the chat list are refreshed, which uses less data
- **13.01** · The search bar and message search are now loaded once instead of with every update, so updates are smaller
- **13.00** · Sending a message to a group now takes far less work when members are not connected
- **12.99** · The Android app now asks much less of the server each time it checks for new messages
- **12.98** · Updates that arrive while you use the chat are now sent in a smaller, packed form, which saves mobile data
- **12.97** · After an update of the program, parts that did not change stay saved in your browser instead of being downloaded again

### Administration

- **12.96** · Undoing the removal of a group member now works even in a full group
- **12.95** · Undoing removals can no longer give the same place in a group twice and overfill it
- **12.94** · Headings, fields, columns, labels and choices in the administration now carry icons, with the same icon for the same thing on every page
- **12.93** · Time zones and language choices in the administration now show flags
- **12.92** · Cancel and back buttons on group pages in the administration no longer wrongly read All users
- **12.91** · Countries are now shown with their flag everywhere in the administration, including statistics, user lists, account pages, groups and announcements
- **12.90** · Choosing a country in statistics or announcements is now done from a list with flags
- **12.89** · The statistics of accounts by language now show the names of the languages
- **12.88** · Flags in the administration are now visible on Windows computers too
- **12.87** · The end date of a role given to someone, of a group member's read-only limit and of a banner announcement already sent can now be changed
- **12.86** · A group photo can now be removed in the administration
- **12.85** · The role editor now has a Cancel button
- **12.84** · Two roles can no longer get the same name, or two ready-made texts the same title
- **12.83** · Giving someone a role they already have now says so instead of replacing its end date
- **12.82** · Saving an edit without changing anything now leaves the stored date as it was and records nothing in the activity journal
- **12.81** · An edit form opened from far down a list now scrolls into view
- **12.80** · Editing a ready-made reason now shows its current name and suggested length
- **12.79** · A saved filter in the administration can now be edited and renamed, or saved as a new one
- **12.78** · Saving a filter under a name already in use now tells you so instead of replacing the other filter
- **12.77** · Administration lists can show up to 500 entries on one page, chosen at the bottom of the list
- **12.76** · Each administration list shows how many entries it has, or how many were found when you search or filter
- **12.75** · An action on many selected entries handles 500 at a time and keeps the rest selected instead of forgetting them
- **12.74** · An announcement planned for a later time is no longer sent to everyone straight away. If the server cannot hold a chat message or email back until then, planning it is refused
- **12.73** · Names in the administration no longer have email addresses attached to them: a person is shown by name, nickname or account number
- **12.72** · The lists of sign-ins, deleted items and approvals have their own Email column, which you can hide
- **12.71** · On an account page and in its restriction and removal windows, the email address is listed separately and marked Email
- **12.70** · In the administration settings, setting names and text values can be read in full, and their boxes start in one straight line
- **12.69** · The search box of an administration list is no longer squeezed by long sorting names
- **12.68** · Buttons that insert a ready-made text in the administration now fit inside their row
- **12.67** · In administration notices, the icon now sits beside the first line of the text
- **12.66** · Hiding a column in an administration list now also hides the same information repeated elsewhere in each row, such as an email address under a name
- **12.65** · Administration pages now stretch from the menu to the edge of the screen, without side margins, side borders or rounded corners
- **12.64** · Rows in administration tables, lists, toolbars, tabs and page buttons stay on one line. A long value ends in dots and shows in full when you point at it, while dates are never cut
- **12.63** · A wide administration table now scrolls sideways within its own area and keeps the buttons of each row in view
- **12.62** · On wide screens, long values stay in their table columns, and text buttons line up with the rest of the page
- **12.61** · Sending email confirmation messages to many accounts at once now skips any account you are not allowed to send one to from its own card
- **12.60** · A member removed or banned from a group by an administrator now stops receiving that group's live updates at once
- **12.59** · On a phone, Back in administration now closes the open form first and then the card, instead of leaving the whole section

### New interface

- **12.58** · Prepared a new interface that will replace the screens one at a time, sharing the same rules as the old ones. The new chat list and chat screens are not switched on yet
- **12.57** · The settings window of the chat list is the first screen to use the new interface, now for everyone, and looks the same as before
- **12.56** · If that window cannot load your settings, it now says so and offers Try again instead of showing a grey placeholder for good
- **12.55** · Your choice of when chats are archived is now saved in one go, so it cannot be left half saved or be replaced by an older choice
- **12.54** · If a choice in that window is refused, you now get a notice and the window closes

## 2026-12-28

### Chats

- **12.24** · A bar above the message box shows which message you are editing
- **12.23** · A very long text is now sent as up to ten numbered messages in order instead of being cut off, and the message box tells you how many will be sent
- **12.22** · Long messages are shown folded, with Show more to read the rest
- **12.21** · Tapping a link to another website now first shows where it really leads, with the choice to open it, copy it or cancel
- **12.20** · A reminder has buttons to congratulate or write to the person, or to hide it
- **12.19** · The member count under a group's name now updates by itself when people join or leave
- **12.18** · The typing note now disappears a few seconds after the other person stops typing, and at once when they hide or leave the page
- **12.17** · You can now ask for a reply on a message you send, and the chat is marked Needs reply in the chat list until somebody answers
- **12.16** · You can ask for a reply only where you are allowed to write, and you can take the mark off again from the message menu
- **12.15** · Accepting or dismissing a message request on one of your devices now updates your other devices too
- **12.14** · Messages, voice and video messages and forwards are sent as soon as you press Send again: the five-second wait with an Undo choice, tried that afternoon, has been removed
- **12.13** · You can now mark a message as important from the message menu, and only you can see the mark
- **12.12** · All the messages you marked as important are collected in the chat info, so you can find them again quickly
- **12.11** · You can now select several messages in a chat and delete them all at once, with a Delete button next to Forward
- **12.10** · In a private chat you can delete the selected messages for the other person too, when every one of them allows it. In a group they are removed for everyone
- **12.09** · If the connection drops while you are sending a message, the chat keeps your text, files and reply and sends them by itself when you are back online, without posting the message twice
- **12.08** · A message waiting to be sent shows a note by the message box with a Don't send choice, and the chat stops trying after about a quarter of an hour
- **12.07** · Replying with several photos at once keeps them together as one album, with the quoted message shown only once
- **12.06** · Forwarded photos from one album now arrive together as one album, marked as forwarded only once
- **12.05** · The chat now has a permanent web address of its own. The temporary one no longer works, so old bookmarks to it need to be saved again
- **12.04** · Invitations and links already kept in the chat were moved to the new address, and your unsent texts and playback positions are kept
- **12.03** · You can report a message, a person or a group to moderators from the message menu, chat info or group info: choose a reason and, if you like, add a comment and a screenshot
- **12.02** · The same thing can be reported only once while it is waiting. There is a daily limit, and reporting pauses after too many unfounded reports
- **12.01** · You now edit a message right in the message field: Enter saves, Shift with Enter starts a new line and Escape cancels
- **12.00** · With the message field empty, the up arrow key opens your last message for editing. A message that is still being sent opens as soon as it has arrived
- **11.99** · Cancelling an edit leaves your unsent text, your reply and your chosen files as they were
- **11.98** · Each chat background now has a pattern of its own
- **11.97** · Dates, the unread divider, ticks, labels above messages and the reply and menu buttons can no longer disappear into the chat background, and received files sit on solid bubbles
- **11.96** · The background you choose now also shows in small chat windows placed on other pages
- **11.95** · You no longer show as offline after leaving the chat and coming back quickly
- **11.94** · A chat you left while picking messages no longer comes back with them still marked
- **11.93** · If updating the open chat fails, it now catches up with the next change
- **11.92** · Jumping to one quoted message and then another no longer removes the new highlight too early, and no highlight ring stays behind after going back
- **11.91** · The list of who reacted to a message now closes when it cannot be loaded, instead of staying open and empty over the error
- **11.90** · Leaving a chat clears the highlight on a quoted message
- **11.89** · A chat menu that cannot be loaded no longer causes a second error
- **11.88** · You can no longer chat with yourself: Saved Messages and "Message Yourself" are gone, and such a chat cannot be started, found, opened or chosen when forwarding
- **11.87** · Messages already kept in a chat with yourself are not deleted, but they are no longer shown

### Chat list

- **11.86** · You can now search every part of the contact lists window, with grey outlines shown while it searches
- **11.85** · You can pick several group chats and add them to a contact list at once
- **11.84** · You can choose to have chats that wait for your reply come back to the top of the list after 1 hour to 3 days, with No reply needed to dismiss one
- **11.83** · You can also have chats with no new messages archived automatically after 7 days to 6 months. Chats that are unread, waiting for a reply or holding an unsent draft stay where they are
- **11.82** · Contact lists can now hold group chats as well as people, and a chat can be put into a list from its menu
- **11.81** · You can put contact lists inside other lists, up to three levels deep, and filtering by a list includes everything inside it
- **11.80** · Contact lists can now have a description, your own order, a default list and a button above the chats
- **11.79** · You can merge or delete several contact lists at once, and copy or move people between lists
- **11.78** · All the chats of a contact list can be marked as read, muted or archived in one go
- **11.77** · You can now move chats into your own archive and bring them back
- **11.76** · Contact lists are now managed in the settings window, and any emoji can be used as a list's picture
- **11.75** · You can now make your own private contact lists, each with a name, an icon and a colour, and filter the chat list by them
- **11.74** · You can add people to a list, also from a chat's info, and start a new group with the people in a list
- **11.73** · Going Back or Forward in the browser now shows an up to date chat list instead of an old copy
- **11.72** · After you edit your profile, the chat list shows the change straight away
- **11.71** · In the chat list you can tell apart a chat where you are asked to reply from one where you asked for a reply
- **11.70** · A waiting message request is now announced by its own button at the top of the chat list, which shows how many there are and opens them
- **11.69** · The number of waiting requests counts only those sent to you, not the ones you sent yourself
- **11.68** · Your profile, settings, appearance, language, administration and log out were brought together in one menu, first opened from a compact row under the chat list and later the same day from your photo
- **11.66** · You can mark a chat as unread from its menu to return to it later. It shows a dot and counts in your unread total until you open it or mark it as read
- **11.65** · Opening a chat no longer makes the chat list jump: it stays where you left it and scrolls only if the chosen chat is out of view
- **11.64** · Older chats you had already loaded further down stay in the list when you open one
- **11.63** · On tall screens the chat list goes on loading older chats by itself without losing the newest ones
- **11.62** · Closed groups no longer appear in your chat list and cannot be chosen when forwarding

### Groups

- **11.67** · The window for creating a group now scrolls when it is long, so the Next button can always be reached
- **11.61** · When creating a group you can now make it an encrypted group, where messages are encrypted on members' own devices. It holds text only, for up to 30 members, and this cannot be changed later
- **11.60** · In an encrypted group only admins can add members, invite links do not work, and new members do not see earlier messages
- **11.59** · An encrypted group names new members and changed keys, so you can compare safety numbers before you send more
- **11.58** · The name, photo, members and message times of an encrypted group are still visible to whoever runs the site
- **11.57** · The owner can now hand a group over to another member from the group info, and stays in it as an admin
- **11.56** · An owner who wants to leave a group is first asked to choose a new owner
- **11.55** · A group can now be protected with a password that people joining through an invite link must type in. Current members stay, and people added by a member do not need it
- **11.54** · After creating a protected group you get its invite link to share together with the password, which is not shown again
- **11.53** · Too many wrong group passwords make you wait before you can try again
- **11.52** · The rules of a public group protected by a password are shown only to its members
- **11.51** · A group's history now says who added whom, who joined through an invite link or was approved, and who became the owner
- **11.50** · These notes appear at once in chats that are already open, including the one telling you that you are the new owner
- **11.49** · A group can now have a minimum age, chosen when it is created and changeable later by the owner. It is checked every time somebody joins or is added
- **11.48** · When a group has an age limit, people who are younger or have not given a birth date cannot take part, including existing members, until they meet it
- **11.47** · Each group can now have its own rules, written when the group is created or later from the group info, and web addresses in them become links
- **11.46** · Members can open the rules from the group info or as a separate page, and people holding an invite link can read them before joining
- **11.45** · When creating a group you can now choose which countries people may join from, and the owner and admins can change the list later
- **11.44** · A country limit is checked against the country in your profile. People who are already in the group stay
- **11.43** · You can also report a member straight from the group member list
- **11.42** · Administrators can have a group closed for writing automatically once a chosen number of people have reported it
- **11.41** · A group whose owner is blocked can be passed to another admin automatically, if this is switched on
- **11.40** · Staff can set rules for a group, such as a waiting time between messages, a member limit or no links, files or voice messages. When a rule stops you, a message says why
- **11.39** · A group verified by staff shows a shield beside its name at the top of the chat
- **11.38** · A group announcement set by staff is shown under the name at the top of the chat
- **11.37** · Staff can hide a group so that nobody joins on their own, or archive it so that nobody can write
- **11.36** · Staff can freeze or close a group that breaks the rules
- **11.35** · A group without a photo now shows a new picture of three people on a coloured circle
- **11.34** · The forward window and the new group screen show the group picture instead of the picture of a single person

### Media and files

- **11.33** · Tapping a quoted video message now takes you to the original message
- **11.32** · Pictures are now saved in a compact modern format
- **11.31** · The full-screen photo viewer now shows the new caption after you edit it
- **11.30** · Before sending a photo you can now add text and emojis to it, with a choice of size and colour
- **11.29** · You can tag people in a photo before you send it
- **11.28** · GIF files can no longer be sent
- **11.27** · The separate GIF tab in search and shared media is gone, and GIFs sent earlier are now found with photos and videos
- **11.26** · The photo and video viewer shows its menu only when it holds more than closing
- **11.25** · Download in the menu of the photo and video viewer now has an icon
- **11.24** · If the sound wave of a voice message once failed to load, it is now tried again instead of staying missing
- **11.23** · Cancelling an upload at the very last moment no longer starts the next file anyway
- **11.22** · Chat info now shows how much has been shared in the chat, counted by kind, with the newest photos and videos right there
- **11.21** · A new shared media window sorts everything shared in a chat into tabs for photos and videos, files, voice messages, links and music, grouped by month
- **11.20** · The shared media window opens at the top, keeps the chosen tab in view and lets you try again when a part fails to load

### Search

- **11.19** · Searching for yourself while picking people now tells you that this is your own account and you cannot write to yourself
- **11.18** · Search counts and calendar days now leave out chats that an age limit closes to you
- **11.17** · Loading more search results across chats now shows every match, even if a message was deleted in the meantime
- **11.16** · Searching your messages now shows the first results sooner
- **11.15** · One search box in administration finds accounts, groups, reports and case numbers
- **11.14** · The search in administration now finds names and texts written in any alphabet
- **11.13** · Message search has a new look: each result shows the photo of the person or chat, name, time, the found words highlighted and a small picture or icon for attachments
- **11.12** · Search results are grouped by day and counted, more load as you scroll, and you are told when it is searching, nothing was found or something failed
- **11.11** · You can search by date: the last 7 or 30 days, this month, one day or a period, picked from month and year lists or typed in, with days that have messages marked
- **11.10** · The search in the chat list now uses the same search field as message search
- **11.09** · In search you can type a day or pick a new period over an old one, and private messages found across all chats say who wrote them
- **11.08** · Search results and the calendar now fit inside short chat windows on other pages
- **11.07** · Search keeps what it shows on screen while its window closes, and no longer blinks when you narrow a search that found nothing
- **11.06** · An earlier name search that fails late no longer throws away your newer search
- **11.05** · In the shared media window you can search files by their name, open an item in the viewer or jump to the message it came from

### Notifications

- **11.04** · Dates in emails about restrictions and removals are now written in your own time zone
- **11.03** · You are told by email when sign-in to your account is paused after many wrong passwords. Devices you have used before are not affected
- **11.02** · You now get a reminder about the birthdays of people you chat with, on the day and the day before, above the chat list and in your chat with them
- **11.01** · You are also reminded of the yearly anniversary of the day your chat with someone began
- **11.00** · On the day itself you also get one notification, in the browser or the Android app
- **10.99** · Hiding a reminder the day before does not hide the one on the day itself
- **10.98** · The email about a new sign-in greets you in your own language
- **10.97** · You can now choose what notifications show: name and message, name only, the number of messages, only New message, or hide them from the locked screen
- **10.96** · Browser notifications now work: you get a notification and a sound for messages in chats you are not reading
- **10.95** · Clicking a notification brings you to that chat, even after the browser has been resting in the background
- **10.94** · With the chat open in several tabs, each new message is announced only once
- **10.93** · The notification settings now explain what to do if notifications are blocked, and that on an iPhone the chat has to be added to the Home Screen first
- **10.92** · Administrators can send announcements as a banner, a chat message or an email to everybody, one language, one country or one group
- **10.91** · An announcement shown on the page has a Close button, or an "I have read it" button when it must be confirmed, and urgent ones stand out in red
- **10.90** · A moderator can answer a report by email, both to the person who sent it and to the person it is about
- **10.89** · Staff can be sent emails about dangerous actions, new reports and appeals, and a daily summary, once this is switched on

### Privacy

- **10.88** · You can now lock any chat with a PIN of 4 to 8 digits. It changes nothing for other people, and nobody is told
- **10.87** · Until you enter the PIN, a locked chat's messages and files stay hidden, also in search, forwarding, the chat list and notifications
- **10.86** · After unlocking a chat you can lock it again at once with Lock now
- **10.85** · If you forget the PIN, you can remove it from the chat by entering your account password
- **10.84** · You can now add a phone number to your account. Others never see it, and people can find you by the whole number only if you allow that in the settings
- **10.83** · You can stop people from finding you by your email address, while your name and username still work
- **10.82** · You can show your profile details, such as bio, occupation, city and birthday, only to confirmed friends, meaning people with an accepted private chat with you. Your name, username and photo stay visible
- **10.81** · A new setting, Show when I'm typing, lets you hide that you are typing, recording or uploading. You still see it when others do
- **10.80** · With read receipts turned off, others cannot tell the moment you read their messages
- **10.79** · You can turn birthday and anniversary reminders off, and stop showing your own birthday. Others see only the day and month, never the year
- **10.78** · The place where a photo was taken and other hidden details are now removed from every photo you send
- **10.77** · Hidden details are removed from videos and audio too, including the titles and cover pictures stored inside music files. This always happens
- **10.76** · Your original upload is not kept, and forwarded files, group and profile photos and pictures attached to reports are cleaned the same way
- **10.75** · You can now start a secret chat with another person: messages are encrypted on your own devices before they are sent. This does not protect you from whoever runs the site itself
- **10.74** · Setting up secret chats gives you a recovery code, shown only once, that you need to read these chats in another browser
- **10.73** · In a secret chat you can compare a safety number with the other person, and you are warned if their number changes
- **10.72** · Secret chats let you reply to, edit and delete messages, but carry text only: files, voice and video cannot be sent in them yet
- **10.71** · When you choose to hide message text in notifications, the text is not put into them at all
- **10.70** · If you delete a message just for yourself, replies to it do not show you its text or file either. Other people still see it
- **10.69** · Group photos can now be kept private, so that they are reached only through the chat
- **10.68** · Marking a chat as unread does not change what other people see as read
- **10.67** · Charts in administration are drawn from totals only, never from details about individual people
- **10.66** · Administrators see how many people read or confirmed an announcement, without counting chat reads of people who turned read receipts off
- **10.65** · When you report a message, its text is attached so the moderator can read it, and you can untick that box to leave it out
- **10.64** · The administration journal can be set to keep entries only for a chosen number of days
- **10.63** · When staff edit an account, the journal notes which details changed but not what was written in them
- **10.62** · You can ask for your account to be deleted, with an answer from an administrator within 30 days
- **10.61** · A download of your own data was offered for part of that day, also to restricted people, and then removed again

### Security

- **10.60** · You are warned when a link looks suspicious, for example when it uses look-alike letters to imitate a well-known site or does not use a secure connection
- **10.59** · After repeated wrong passwords, sign-in is paused for longer each time, and the page counts down until you can try again
- **10.58** · Administrators must type their own password before changing an account's email address or resetting its two-step sign-in, and the owner is signed out everywhere and told by email
- **10.57** · Wrong two-step sign-in codes are limited per day, and you get an email if somebody enters your password and then many wrong codes
- **10.56** · When your account is signed in to from a new device, you see an alert where you can answer It was me or It was not me, which signs that device out
- **10.55** · The sign-in alert also appears on pages you already have open, without reloading them
- **10.54** · Confirming a staff member's email address is allowed only to people with the right to do it
- **10.53** · Staff cannot lift a restriction placed on themselves
- **10.52** · When your access to a chat ends, for example because a request is dismissed or an age limit applies, you stop receiving its live updates
- **10.51** · A device not used for 30 days, or signed in for more than 180 days, is signed out automatically
- **10.50** · Actions in a chat are allowed only to members of that chat
- **10.49** · Messages in a closed group cannot be forwarded or reported
- **10.48** · Links to protected photos and files now expire after a while
- **10.47** · Backup copies of the chat's data are saved only in encrypted form
- **10.46** · The text of your messages is now stored encrypted, and search still finds it
- **10.45** · Files sent in messages are kept in a private area that is reached only through the chat
- **10.44** · Messages and files now carry a hidden seal: if one is changed from outside the program, it is hidden behind a notice saying it failed its security check
- **10.43** · A message that fails this check cannot be edited, forwarded or quoted, and its file and file name are kept out of the chat
- **10.42** · The chat's pages load their content only from the chat itself, as an extra guard for your account and messages
- **10.41** · The chat's pages cannot be shown inside other websites
- **10.40** · Files you open or download carry the name the sender gave them, and the internal name a file is stored under stays private
- **10.39** · The secret codes used for password reset and two-step sign-in are never saved along with a form that has to be shown again
- **10.38** · Your profile text, the details of where you are signed in and the reports you send are now stored encrypted
- **10.37** · Notes, answers and journal comments written by staff are now stored encrypted
- **10.36** · Removing or banning a group member, changing a group owner and lifting a restriction in administration now ask for the password of the staff member and a reason
- **10.35** · Changing the security settings asks for the password
- **10.34** · Staff can be signed out automatically after a chosen time without activity
- **10.33** · The last administrator can no longer be taken away by mistake
- **10.32** · Removing accounts or groups, merging groups and permanent bans can be set to need a second administrator to confirm
- **10.31** · Two-step sign-in with an authenticator app and one-time recovery codes can be switched on for everyone who wants it or required for staff, and then appears in settings
- **10.30** · Limits can be set on messages per minute, new chats and invitation links per day and new accounts from one network per day
- **10.29** · Use of the administration can be limited to chosen networks
- **10.28** · Staff can see where an account is still signed in and sign it out there
- **10.27** · Staff roles decide who may see and do what in administration
- **10.26** · Searches that include deleted chats now reach only the conversations you are a member of
- **10.25** · Staff can stop a banned person from registering again with the same email address or email domain
- **10.24** · Every attempt to sign in is now recorded, and staff can look through the history
- **10.23** · A blocked account cannot sign in, and if it is already signed in it is signed out at its next step
- **10.22** · Error pages never show internal technical details

### Accounts and sign-in

- **10.21** · When sign-up is by invitation only, a new account can be created only with an active invitation
- **10.20** · The Devices and password page also lists your recent sign-ins
- **10.19** · Asking for your account to be deleted is now under Security and privacy in the settings and asks you to confirm. You can see that your request is waiting for an answer within 30 days
- **10.18** · The option to download a copy of your data has been removed
- **10.17** · The lists of your devices and sign-ins now show the approximate place of each one
- **10.16** · A new Devices and password page in the settings lists the devices signed in to your account and lets you name each one
- **10.15** · From that page you can sign out any single device, or all the other devices at once
- **10.14** · You can change your password on the same page, which also signs out your other devices
- **10.13** · The email about a restriction now says that you can appeal by signing in
- **10.12** · Administrators can keep registration open, close it or allow it only through an invitation link, and choose which email domains are accepted
- **10.11** · Administrators can set password rules: the shortest length and whether capital letters, digits and symbols are needed
- **10.10** · You can attach a picture, PDF or text file to an appeal
- **10.09** · A banned person who enters the right password sees the reason in their own language, when the ban ends and how much time is left, and is also told by email
- **10.08** · Staff can warn an account, and the person then sees a notice with the reason and confirms having understood it
- **10.07** · Instead of a full block, staff can make an account read-only or switch off single things such as text messages, attachments, voice messages, video, reactions, forwarding, new chats, groups, invitations or profile editing
- **10.06** · A read-only account gets no message field, so there is nothing to type into by mistake
- **10.05** · An account can be held back until its email address is confirmed
- **10.04** · A restricted person can appeal from the notice screen and see whether the appeal is under review, accepted, shortened or rejected
- **10.03** · A public community rules page lists what an account can be restricted for, with 20 main topics such as spam, fraud and harassment, in all 26 languages

### Profile

- **10.02** · You can now choose the emoji for your status from an emoji picker
- **10.01** · You can keep your own list of quick statuses: remove ready-made ones and bring them back, reuse recent ones, or save a text without setting it
- **10.00** · You can now set a short status with an emoji, shown next to your name to people who may see your profile
- **09.99** · You choose when a status disappears, from 30 minutes to a time of your own, or never
- **09.98** · Ready-made statuses such as Busy, In a meeting or At lunch can be picked from a list
- **09.97** · You can now add your education and places of work to your profile
- **09.96** · You can add your marital status and choose who sees it, which by default is only confirmed friends
- **09.95** · You can add links to your website and your pages on other networks
- **09.94** · You can now add your birth date to your profile. It is your own statement, is not verified, and can be set only once
- **09.93** · Your time zone now fills itself in when you choose a country and city, or the country alone, and you can still change it by hand
- **09.92** · Choosing a city without a country also sets the time zone. When several places share the name, the one with the most people is used, also if you type it without accents
- **09.91** · Discarding profile changes now brings back the proper names in the lists, including the time zone, without it being filled in again
- **09.90** · Unsaved profile changes are no longer lost by going back, pressing Escape or clicking outside: the form comes back into view so you can save or discard them
- **09.89** · Your profile now offers 64 occupations instead of 24, listed alphabetically in your language in a taller list
- **09.88** · Every occupation has its own coloured icon
- **09.87** · Your city has a coloured map pin in the profile, in the city list and in chat info
- **09.86** · When you search for your city in the profile, the list is no longer replaced by the late results of an earlier search

### Settings

- **09.85** · The settings window now takes the whole screen, with the list of sections on one side and the chosen section beside it
- **09.84** · The browser's Back button now closes the settings window on a computer too
- **09.83** · You can now choose how dates and times are written, including a 12-hour or 24-hour clock
- **09.82** · If you have not chosen a time zone in your profile, times and dates are shown in your device's time zone
- **09.81** · Every section of settings now opens in one window of the same size, with a fixed heading and bottom bar, filling narrow or short screens
- **09.80** · Language now has a settings section of its own
- **09.79** · On wide screens the settings window is much wider, with the list of sections on the left and the chosen section beside it
- **09.78** · The wide settings window with two parts also opens from small chat windows on other pages
- **09.77** · The wide settings window opens with the first section already shown and keeps the section you are in marked in the list
- **09.76** · A section shown beside the list has a single close button, and Back or Escape close the window
- **09.75** · The settings window stays in place while it closes instead of sliding or jumping
- **09.74** · On short screens the settings window can no longer scroll its own title out of view
- **09.73** · Theme, text size and chat background are now together in one Appearance section of settings, with a preview
- **09.72** · Searching in settings takes you straight to the theme, text size or background, and the reset button now says that it resets text and background
- **09.71** · Each theme choice (light, dark or the same as your device) has an icon and a short description
- **09.70** · Moving between sections of settings and closing its windows no longer flickers or goes blank for a moment
- **09.69** · The small samples for choosing a chat background now show each pattern and colour direction correctly

### Interface

- **09.68** · Empty lists and searches with no results now show an icon, a short title and, for searches, a hint about what to try
- **09.67** · Buttons now show a spinning sign while what you pressed is being done
- **09.66** · The settings windows show grey outlines of their content while they load
- **09.65** · Tick boxes and the fields for files, dates, colours and numbers now share the chat's look
- **09.64** · Buttons that had no icon now have one
- **09.63** · Windows and side panels now look and behave the same way everywhere
- **09.62** · Drop-down lists now share one design that matches the chat, with a small picture beside every choice
- **09.61** · Emoji pickers, lists and menus now stay inside the visible screen, even when it turns or changes size
- **09.60** · While a menu or popup is open, the chat, message or person it belongs to stays highlighted
- **09.59** · If you leave a chat just after choosing something from its menu, the delayed result no longer affects the page you moved to
- **09.58** · Several new sign-ins show as one alert with a count of the others
- **09.57** · A long chat name now takes up to two lines at the top of the chat, even when a member count or typing note is shown under it
- **09.56** · Questions that ask you to confirm something now appear in windows that match the chat instead of the browser's plain boxes
- **09.55** · Popups, windows and banners now open and close with a smooth motion
- **09.54** · Your account menu now opens from your photo in the top right corner, and the bar under the chat list is gone
- **09.53** · Wirechat has a new icon, a white speech bubble on a teal background, in browser tabs, on the installed app, in notifications, in emails and on Android
- **09.52** · While a chat is loading you now see grey outlines in the shape of its content instead of an empty screen
- **09.51** · Only one menu is open at a time: opening a chat menu, a message menu or the emoji picker closes the others
- **09.50** · The Back button now closes an open menu first, including the menu of the photo viewer, instead of leaving the screen behind it
- **09.49** · The emoji picker now shows that it is loading, and offers to try again if it fails to load
- **09.48** · The rows of emojis now fit the width of the picker, also on computers
- **09.47** · Every button now carries a small picture showing what it does
- **09.46** · Long button names in chat info continue on a second line instead of being cut off
- **09.45** · The message request, stop recording and video sound buttons now have the same soft colour shading as other buttons
- **09.44** · Long lists now load the next part by themselves as you reach the end, with no "load more" button
- **09.43** · Administrators can show a notice on every page until a chosen date
- **09.42** · A maintenance mode can show visitors a message asking them to come back later
- **09.41** · Screens, windows, side panels, menus, pop-up messages, new messages and loaded photos now fade in gently instead of popping up
- **09.40** · Changing page, switching theme and closing windows now blend smoothly
- **09.39** · A small chat window on another page stays visible while it fades closed or changes to another chat
- **09.38** · Pressing Back when a window refuses to close no longer makes the next press take you off the page
- **09.37** · When something fails in the chat, the program now explains it in your language, with a short pop-up message or a notice where the content would have been
- **09.36** · The chat page tells you when your device is offline
- **09.35** · If you lose access or your sign-in runs out, a small chat window on another page now says so right where the chat was
- **09.34** · Wrongly filled fields, photos or videos that will not load, empty or failed lists and pop-up messages now look the same everywhere
- **09.33** · Each pop-up message keeps the colour of its type on its icon, so success and errors are easy to tell apart
- **09.32** · Error pages have a new design that says in plain words what happened, such as no access, nothing here or page expired, with a button to go back, reload or sign in
- **09.31** · Where a menu held only one choice, there is now a button that does it straight away, for example in chat info, on group member rows, on messages, at the top of the chat list and on the attach button

### Phones

- **09.30** · Holding a finger on the screen no longer selects text by accident
- **09.29** · Holding a finger on a chat in the list now shows that it is pressed before the menu opens
- **09.28** · The phone keyboard now stays open when you tap Send, so you can keep typing
- **09.27** · The no connection notice now appears under the header instead of covering the box you are typing in
- **09.26** · On a phone held sideways, windows such as Forward now fit the screen, so the Send button and the ends of lists are no longer cut off
- **09.25** · On a phone held sideways the chat now stays clear of the camera cut-out at the side
- **09.24** · On touch screens the small buttons beside a message no longer come back after you close a menu
- **09.23** · The emoji button is now available on phones, also while editing a message, and the emoji picker stays within the screen
- **09.22** · On touch screens the keyboard is put away when you open emojis, and Escape closes the picker even while it is still loading
- **09.21** · The standard home screen icons are kept when an uploaded picture cannot replace them
- **09.20** · A picture uploaded by an administrator can be used as the icon when the chat is added to a home screen
- **09.19** · On the narrowest phone screens the hint inside the message field now fits

### Android app

- **09.18** · Two phones with the Android app can now send each other text messages over the same Wi-Fi or by Bluetooth, without internet. Press and hold the app icon and choose Nearby
- **09.17** · Before any nearby message is shown or sent, both people compare a safety code and confirm that it matches
- **09.16** · Nearby messages stay only on the two phones, apart from your normal chats
- **09.15** · In a nearby chat you can see whether a message was delivered, send a failed one again, block a phone or delete the chat
- **09.14** · A screen in the Android app now explains why it wants to show notifications, and lets you allow them or decide later
- **09.13** · Checks the Android app makes by itself in the background do not count as you using that device
- **09.12** · The version of the Android app you have is now shown at the bottom of the settings
- **09.11** · If the chat runs on a computer in your home network and that computer's address changes, the Android app now finds it again by itself
- **09.10** · You can now lock the Android app with your fingerprint, face or phone code: press and hold the app icon and choose App lock
- **09.09** · With the lock on, the Android app asks you to unlock it when it starts and after half a minute in the background
- **09.08** · Screenshots and screen recording of the Android app are blocked, and the list of recent apps does not show your chats
- **09.07** · If your phone hides notification contents on its lock screen, the Android app shows only New message
- **09.06** · When you are signed out, the Android app clears the message notifications and page history it had kept
- **09.05** · When a newer Android app is out, the app asks you to update before you continue, downloads it from your own site and installs it after you confirm
- **09.04** · The Android app connects only over secure, encrypted connections, and there is no way to skip a security warning
- **09.03** · Before opening the site, the Android app checks that it really is your own Wirechat and refuses to connect if it is not
- **09.02** · The Android app now tells you about new messages while it is in the background, without using an outside notification service. A quiet note on the phone shows that it is waiting for messages
- **09.01** · An Android notification shows the sender's name, photo, message and time. Chats you muted stay quiet
- **09.00** · Reading a chat on another device clears its notification from your Android phone about a minute later
- **08.99** · Wirechat now has its first app for Android phones, where you sign in and use the same chats as in the browser
- **08.98** · Files and documents from your chats can be downloaded and saved in the Android app
- **08.97** · When the site is having a problem, the Android app offers Try again instead of asking you for the site address

### Accessibility

- **08.96** · If your device is set to reduce motion, loading signs stay still instead of spinning or pulsing
- **08.95** · After you save your profile, the keyboard stays where you were on the page
- **08.94** · After you allow browser notifications, the keyboard stays where you were on the page
- **08.93** · The date label at the top of a chat, which opens the calendar, is now easier to tap
- **08.92** · Screen readers now call the buttons of voice messages and audio players Play, Pause and Mute instead of describing them as video controls
- **08.91** · If you narrow the screen and then close settings, the keyboard stays on the back button instead of losing its place
- **08.90** · Search results can be moved through with the arrow keys
- **08.89** · If your device asks for less motion, the new fading effects are switched off
- **08.88** · The tabs of shared media can be moved through with the keyboard

### Languages

- **08.87** · The language you choose is now saved to your account and follows you to every device, including the Android app
- **08.86** · The Android app now lets you pick its language, and follows your account's language by default
- **08.85** · When the chat is in Russian, you can search for emojis by typing Russian words
- **08.84** · Error messages and field names in the administration are now translated
- **08.83** · Administration messages about failed uploads and fields that must stay empty are translated too, and messages about dates show the actual date instead of the word today
- **08.82** · The whole administration area is translated into all 26 languages
- **08.81** · Emails about a restriction are written in the language the person used last

### Speed

- **08.80** · Chats you have closed stop receiving live updates in the background, and open chats load with less work
- **08.79** · After the chat is updated, your browser picks up the new version straight away instead of keeping an old copy
- **08.78** · The chat loads less at the start: the emoji picker is fetched only when you first open it
- **08.77** · The forward window and group chats open with less waiting, especially when your groups have many members
- **08.76** · When somebody is typing, only the typing line is redrawn
- **08.75** · Photos you have sent or removed no longer stay in the memory of your device
- **08.74** · Time zone lists and lookups in the profile are quicker
- **08.73** · Lists, account and group cards and reports in administration open faster
- **08.72** · The chat list does less work each time somebody types or comes online

### Administration

- **08.71** · Titled blocks in the administration that had no icon now have one
- **08.70** · Staff can remove a member's status
- **08.69** · Administrators can see the current sign-in pauses and lift them
- **08.68** · Photos in the administration are shown only to staff who are allowed to see that kind of record
- **08.67** · Downloading administration lists and statistics as spreadsheet files has been removed
- **08.66** · Only staff with the right permission can download evidence files
- **08.65** · Administration pages can now be zoomed with your fingers on a phone
- **08.64** · Lists in the administration show the same grey outlines while they load
- **08.63** · Administrators can correct a member's birth date
- **08.62** · A system page shows disk space, the largest accounts, groups and files, whether services are running and any warnings
- **08.61** · Old files can be cleaned up from the system page, after a preview of what would be deleted
- **08.60** · Files that no longer belong to any record can be found from the system page
- **08.59** · Failed background tasks can be retried or removed
- **08.58** · The system page counts records whose file is missing
- **08.57** · The system page also shows when background tasks were last carried out
- **08.56** · Administration has a new design with a grouped menu: overview, people and chats, moderation, rules and messages, and system
- **08.55** · Record pages, forms, statistics and settings in administration are laid out more clearly
- **08.54** · Tables in administration fit the screen without sideways scrolling, and turn into readable cards where there is not enough room
- **08.53** · Statistics can show any period, compare it with the one before and break it down by language and country
- **08.52** · A list of what needs attention shows open reports, waiting appeals and approvals, failed background tasks and how full the disk is
- **08.51** · Statistics are also drawn as interactive charts by day, and if the charts cannot load the same figures appear as a table
- **08.50** · Many actions can be taken back from the journal as long as nothing has changed since. Actions that sent email, erased data or gave rights cannot be undone there
- **08.49** · Lists in administration now share the same controls and can act on several rows at once
- **08.48** · Data requests, saved texts and failed background tasks have pages of their own
- **08.47** · A record can be looked at in a panel beside its list, without leaving the list
- **08.46** · That side panel says when an account is in the recycle bin
- **08.45** · Administrators can choose who may start new chats and create groups: everyone, staff only or administrators only
- **08.44** · Staff get a list of reports ordered by urgency, where they can take one, keep internal notes and write their decision
- **08.43** · A group card in administration shows whose invitation link each member joined through
- **08.42** · Every account, group, case or file mentioned in administration can be clicked to open its own page
- **08.41** · Those pages also list related things, such as appeals, cases, journal entries and files
- **08.40** · A restriction can run for a set time or until it is lifted, with its own length for the registration ban, a linked report and the choice to sign the person out everywhere at once
- **08.39** · Reports and cases in administration show more, including profile details and who imposed and handled a case
- **08.38** · Times in administration are shown in your own time zone
- **08.37** · A restriction waiting for a second approval keeps the length of its registration ban
- **08.36** · Sending or stopping announcements and dangerous actions on group members now ask staff to confirm first
- **08.35** · The suggested next restriction now also counts earlier ones that had been replaced
- **08.34** · Staff can edit, add, reorder and switch off the reasons for restrictions, with wording for each language and words to find them by
- **08.33** · Staff can save ready-made texts for their decisions
- **08.32** · Staff are warned when a colleague has the same account, group or report open
- **08.31** · A roles page lets administrators create their own staff roles with chosen rights and give a role that ends on a set date
- **08.30** · A settings page in administration changes the site name, accent colour, logo, icon, default language and email sender
- **08.29** · Administrators can switch off or limit attachments, voice and video messages, forwarding, reactions, editing, deleting, pinning and read times
- **08.28** · Administration has a full group list and a card for each group with its members, invitations, join requests and statistics
- **08.27** · Staff can create a new group from the group list in administration
- **08.26** · From a group card staff can add, remove or ban members, change the owner and admins, message the members, merge duplicate groups and clear the messages of a chosen period
- **08.25** · The user list and user cards count only the chats and groups a person is still in
- **08.24** · The user list in administration shows nickname, country, language, photo and counts, and can be filtered and sorted
- **08.23** · Each account has a card with its details, groups, sign-ins and history, where staff can correct the profile, add notes, confirm the email address or send a password or confirmation email
- **08.22** · Staff can answer an appeal by replacing the restriction with a different one
- **08.21** · Lists in administration let staff hide columns and save filters under a name
- **08.20** · Staff can deactivate an account, erase its personal details or delete it completely, and can hand its groups to somebody else. The person is told by email
- **08.19** · Removed accounts and groups go to a recycle bin where they can be restored. What is marked to be erased or deleted is removed for good after 30 days
- **08.18** · Staff can ban an account for a time (from an hour to a year, or up to a chosen date), for good or until its password is changed, picking a reason from a searchable list and confirming with their own password
- **08.17** · Every restriction stays in the history of the account
- **08.16** · Administration keeps a journal of blocking, unblocking and group deletion that nobody can edit, with filters
- **08.15** · A new administration area lets staff search accounts, block and unblock them, look into groups, delete them and see site totals

### Hosting

- **08.14** · When the chat is very busy, your action now waits a few seconds, and if it still cannot be saved you are asked to try again
- **08.13** · After moving the chat to another hosting service, a settings file that cannot be read is now named clearly in the error
- **08.12** · Upgrade: GIF support was removed, so delete GIF wording from your own screens and texts, and replace custom code that filtered GIFs
- **08.11** · Upgrade: publish the chat's program files again and rebuild the styles, because the emoji picker is now fetched separately and fits narrow screens
- **08.10** · Upgrade: copy your changed message and message box screens again, for editing in the message box
- **08.09** · Upgrade: clear or rebuild the saved settings after updating, because the list of reaction emojis is now a setting
- **08.08** · Upgrade: copy your changed privacy settings screens again to get the Show when I'm typing choice

### Behind the scenes

- **08.07** · Building blocks were brought up to date, checking tools for developers were replaced, the inner workings were tidied and leftovers of deleted messages and members are cleared away
- **08.06** · For the people who run the chat: a choice of which reaction emojis are offered, and new installations that get everything they need
- **08.05** · Internal tools for sample records now remove only what they added and leave changed records alone
- **08.04** · Program code, screens and styling were tidied into shared parts kept in one place, unused code was removed and an automatic check keeps it that way

## 2026-12-27

### Chats

- **08.03** · When you reply to a photo, the photo itself is shown above the message box and in the chat
- **08.02** · If the site refuses to send, save, react to or delete a message, what you were writing stays and a short notice in your language says so
- **08.01** · Going quickly back and forward no longer brings back a reply or attachment you already sent, or shows late updates on the wrong page
- **08.00** · Coming back to a chat puts you where you were reading, and messages that arrived while it was hidden stay unread
- **07.99** · Scrolling with the keyboard or mouse wheel just as older messages arrive is no longer lost, also while the message box changes size
- **07.98** · Deleting the message at the top of your view no longer makes the chat jump
- **07.97** · Text you have selected stays selected while you scroll through nearby messages
- **07.96** · Large histories brought in from elsewhere can be scrolled through, and messages without a date are kept together instead of vanishing
- **07.95** · When a video or recording is withdrawn, its preview also leaves the replies to it
- **07.94** · Very long messages in any alphabet are still delivered instantly, as the live notice now carries only the beginning
- **07.93** · Others are told about edits, reactions, invitations and request answers only after they are saved
- **07.92** · A problem with instant delivery no longer stops your answer to a message request from being saved
- **07.91** · A late or unrelated update no longer shows a message twice, brings back a removed one or clears your unsent text
- **07.90** · With two chat windows on one page, using a window in one no longer disturbs the text or your place in the other
- **07.89** · Message times stay in your local time after the chat updates, also on screens a site has customised
- **07.88** · Clearing the history of a chat now also works fully for a chat you had deleted earlier
- **07.87** · Pin important messages in private chats, or in groups if you are an admin
- **07.86** · In a private chat you can pin a message for both people or only for yourself
- **07.85** · A short note in the chat says when someone has pinned a message
- **07.84** · A bar under the top of the chat shows the newest pinned message and lets you step through older ones
- **07.83** · Open the list of pinned messages to unpin one or all of them
- **07.82** · When a newer message is pinned, the bar now brings it to the front
- **07.81** · The pinned bar now updates straight away when a pinned message is edited or deleted
- **07.80** · Pinned voice and video messages are now named as such instead of showing a file name
- **07.79** · A line now marks where your unread messages begin when you open a chat
- **07.78** · If the first unread message is far above, a button takes you to it
- **07.77** · When you reach the end of a chat, pull up a little further to open your next unread chat
- **07.76** · Text you have typed but not sent is now kept for each chat, even if you reload the page
- **07.75** · Web addresses and email addresses in messages can now be clicked
- **07.74** · When someone does not accept your voice or video messages, the record buttons are dimmed and tell you why
- **07.73** · Each message offers six quick reactions, and a plus button opens a much larger set
- **07.72** · Double tap or double click a message to leave your favourite reaction, which you can change or turn off
- **07.71** · The message menu lists who reacted
- **07.70** · A new reaction gives a little bounce
- **07.69** · A button takes you back to the latest message and counts the new ones that have arrived
- **07.68** · Switching from one chat to another no longer causes an error
- **07.67** · A similar menu opens when you right click the top bar or an empty part of the open chat
- **07.66** · You can no longer start a chat with yourself. Saved Messages still keeps whatever you forward to it
- **07.65** · Chats you already had with yourself and their messages are kept, but you can no longer write in them
- **07.64** · The menu of your own message now shows when it was read, for up to seven days
- **07.63** · Forward a message to up to 20 chats at once, including your Saved Messages
- **07.62** · Select several messages and forward them together
- **07.61** · When forwarding you can add your own comment, and choose whether to show the original sender's name
- **07.60** · When forwarding files you can leave their captions out
- **07.59** · Choose Quote in a message menu to reply to just the part you select, up to 1,024 characters
- **07.58** · Tap a quote to jump to the original message, with the quoted part marked
- **07.57** · A quote stays when the original is edited and disappears when the original is deleted for everyone
- **07.56** · In a private chat either person can now delete any message, either for both people or only for themselves
- **07.55** · See under a name whether someone is online or when they were last seen
- **07.54** · See when someone is typing, recording a voice or video message, or sending a photo, video or file
- **07.53** · Ticks next to your message now show whether it is sending, sent, delivered or read
- **07.52** · Press and hold a message, or right click it, to open its menu
- **07.51** · Swipe a message to the left to reply to it

### Chat list

- **07.50** · Voice and video messages are named as such in the chat list
- **07.49** · Chats that you may no longer see leave the list even after you have scrolled further
- **07.48** · Chats with unsent text are marked as a draft in the chat list
- **07.47** · Right click or press and hold a chat in the list for a menu: open it, mark it read, search, view its info, clear its history, delete it or leave
- **07.46** · Rows in the chat list and the top of a chat no longer jump when someone starts typing

### Groups

- **07.45** · Type @ in a group to mention a member, picking them from a list
- **07.44** · The list of members shows their photos and unique nicknames, so two people with the same name are not mixed up
- **07.43** · You can also mention members while editing a message, though an edit does not send them a new notification
- **07.42** · A deleted group now closes straight away in other open windows too
- **07.41** · An invite link that no longer works now opens a friendly page that suggests asking for a new one and takes you back to your chats
- **07.40** · Messages from people who left or were removed now stay in the group history under their names
- **07.39** · A new group now appears in the chat list even before anyone has written in it
- **07.38** · In groups of up to 100 members you can see who has seen your message
- **07.37** · Groups now show how many members are online

### Media and files

- **07.36** · A recording stays in its preview when its upload finishes, and sending it updates both the chat and the chat list
- **07.35** · Voice and video messages are off until whoever runs the chat switches them on, and sending one keeps the text you have typed
- **07.34** · Where only video messages are switched on, you can also attach and drop videos
- **07.33** · The small preview of a video you are replying to no longer reloads while you type, and cancelling the reply keeps your text
- **07.32** · Files you may not open no longer offer a Download button
- **07.31** · Closing the photo and video viewer stops whatever it was playing
- **07.30** · Several files are uploaded together, sending waits until they have arrived and cancelling keeps your unsent text
- **07.29** · Switching attachments off now covers both files and photos, including any already picked
- **07.28** · Photos and videos sent together are now shown as one album, and each still has its own menu, reactions and delete
- **07.27** · Videos of a minute or longer now continue from where you left off, in the same browser
- **07.26** · Photos sent as pictures are now made smaller before they are uploaded. Photos sent as files are left as they are
- **07.25** · Choose HD to send a photo in higher quality, and your choice is remembered
- **07.24** · A new button lets you cancel an upload while it is in progress
- **07.23** · Change the order of your attachments before sending them
- **07.22** · While you record, a live level shows that the microphone is picking up sound
- **07.21** · Paste a copied file straight into the message box to attach it
- **07.20** · The recorder now asks before Delete throws a recording away
- **07.19** · A chat or group's info screen now lists its shared photos and videos by month, plus files, links, music, voice messages and GIFs
- **07.18** · Record voice messages and video messages right in the chat
- **07.17** · Pause and resume a recording, then listen to it or watch it before sending, record it again or delete it
- **07.16** · Choose which camera and microphone to record with
- **07.15** · Voice and sound messages now sit in smaller bubbles, with the time and ticks on the same line as their length
- **07.14** · The playback speed button is there before you press play
- **07.13** · The unplayed dot now goes away once you have played a voice message
- **07.12** · Sounds and videos now show their real length instead of zero
- **07.11** · Music and other sound files can now be sent and played right in the chat
- **07.10** · While listening you can choose the playback speed and adjust the volume
- **07.09** · Photos and videos now open in a full-screen viewer, where you can move between them with arrows or a swipe
- **07.08** · From the full-screen viewer you can download a photo or video, or jump to the message it was sent in
- **07.07** · Drag files from your computer onto a chat to attach them
- **07.06** · You can now send videos and files of up to 50 MB

### Search

- **07.05** · Search inside a chat by words, sender, type of message and day, step through the results and jump to any of them
- **07.04** · Search all of your chats at once from the chat list
- **07.03** · A built-in calendar lets you pick a day, with month and year views, and in a single chat it greys out days with no messages
- **07.02** · Tap a date inside a chat to open the calendar and jump to another day
- **07.01** · The search button no longer pushes the chat menu off narrow screens
- **07.00** · Picking a day now narrows your search results
- **06.99** · Find people to chat with by their name, username or full email address

### Notifications

- **06.98** · Clicking a notification prefers a tab that already has that chat open
- **06.97** · Mute a chat for one hour, eight hours, a week or until you turn it back on, from the chat list or the top of the chat
- **06.96** · Messages in a muted chat still arrive and are counted, without a notification or sound, but you are still notified when someone mentions you
- **06.95** · The notification settings now have a button that lets this browser show notifications, and the browser is no longer asked for permission when a message arrives

### Privacy

- **06.94** · Messages you cleared no longer reappear inside later replies that quote them
- **06.93** · Your unsent drafts are removed from the device when you log out
- **06.92** · Hidden details, such as where a photo was taken, are now removed from photos sent as pictures
- **06.91** · Choose who can start a new private chat with you: everybody or only your contacts. Chats you already have stay open
- **06.90** · Choose who can send you voice and video messages in private chats
- **06.89** · Choose who can add you to groups. Invite links that you open yourself still work
- **06.88** · Choose who can see your profile photo. Everyone else sees your initials
- **06.87** · Add exceptions to these choices, so that particular people are always or never allowed
- **06.86** · Block people so that they cannot message you, see whether you are online or add you to groups
- **06.85** · Your privacy choice for your profile photo now applies to notifications too
- **06.84** · Read times are hidden in both directions if either person has turned read receipts off
- **06.83** · Choose who can follow a link back to your account from forwarded copies of your messages. Everyone else sees only your name
- **06.82** · Once a message is deleted, replies that quoted it no longer show its text
- **06.81** · Choose who can see when you were last seen and when you are online (everybody, your contacts or nobody), with exceptions for particular people
- **06.80** · If you hide your exact status from someone, they see only a rough one, such as last seen recently, and you see only a rough one for them too
- **06.79** · The extra profile details are optional. People in your private chats can see them, except your language and time zone

### Security

- **06.78** · A quote is shown only when it comes from the same chat
- **06.77** · A message you have typed can be sent only by the account that typed it, and pages left open check who is signed in
- **06.76** · After you sign out or switch accounts in another tab, open pages clear what they showed, also when you go Back or Forward
- **06.75** · The site's own rules about who may see a chat now also cover group details, group actions, protected files and shared media
- **06.74** · Live updates reach only the right account on sites with several kinds of sign-in
- **06.73** · Changes sent from an open page are now checked more carefully before they are accepted

### Accounts and sign-in

- **06.72** · Accounts whose codes look alike, such as 007 and 7, are never mistaken for each other
- **06.71** · The emails for confirming your address and resetting your password have a new, illustrated design

### Profile

- **06.70** · The profile form is now split into sections for your account, about you, location and preferences, with clearer fields
- **06.69** · The form now counts the characters of your bio
- **06.68** · A hint explains which characters a username may contain
- **06.67** · When something is wrong, the field that needs fixing is now marked
- **06.66** · A note now tells you that others can find you by your username, and that people in your chats and groups can see it
- **06.65** · Choose your interests from 274 suggestions in 16 groups, each with an emoji and translated into every language of the app
- **06.64** · Interests can also be found by their English names, with the best match first, and you can still add your own words
- **06.63** · The same interest can no longer be added twice under its names in two languages
- **06.62** · Every country is listed with its flag, and you can also find it by its English name or its short code
- **06.61** · The profile lists now put the best matches first
- **06.60** · Typing over a value you already chose in a profile list now replaces it
- **06.59** · Each occupation now has its own little icon
- **06.58** · Every account now has its own nickname, made from the name, which is used when someone mentions you
- **06.57** · Pick your time zone, country, city, occupation and interests from searchable lists, with names shown in your own language
- **06.56** · If your city or occupation is not in the list, you can type your own
- **06.55** · A person's info screen now shows their interests as small labels and their country by name
- **06.54** · Add more about yourself: a username, a short bio, occupation, city, country, preferred language, time zone and interests

### Settings

- **06.53** · Features that have been switched off stay off in settings and request windows that are already open
- **06.52** · Each Security and Privacy setting is now a row that shows your current choice and opens in place
- **06.51** · You are now told whether a privacy change was saved
- **06.50** · The settings search can now open a particular privacy setting for you
- **06.49** · A privacy row you open now scrolls into view
- **06.48** · The Security and Privacy settings now have icons throughout, so choices are easier to spot

### Interface

- **06.47** · Where a chat is loaded only when it is needed, a loading note in your language is shown meanwhile
- **06.46** · Long sender names stay inside narrow message bubbles
- **06.45** · In a chat that sits inside another page, pressing Escape to close a window or menu no longer closes the chat itself
- **06.44** · Thirty new chat backgrounds, including gradients, patterns and calm plain colours, each with a light and a dark version
- **06.43** · Choosing a background now recolours the whole page to match, including message bubbles, borders and buttons
- **06.42** · Buttons, headers, message bubbles and other surfaces now have soft colour shading that follows the chat colours
- **06.41** · Pictures and names at the top of a chat, list rows, menus and section titles are now lined up neatly
- **06.40** · The top of a chat no longer lights up when the mouse passes over it
- **06.39** · The hint in an empty message box now stays on one line
- **06.38** · The word "edited" now sits next to the time, inside the message bubble
- **06.37** · Chat and group info have a new layout, with a large picture and name at the top and buttons for message, search and more
- **06.36** · Below them, details and group settings sit in neat cards, followed by shared media, with delete or leave actions at the very bottom
- **06.35** · The status under a name has a new look: a soft green online label, a small clock for last seen and three dots while someone types
- **06.34** · Message bubbles, bars, menus and windows now have soft shadows
- **06.33** · Borders now have a proper neutral colour in the light look

### Phones

- **06.32** · On narrow screens, switches and the small edit button are no longer drawn as oversized blocks, and are still easy to tap
- **06.31** · On narrow screens, the message box and the group forms now keep their shape
- **06.30** · Add the chat to your phone's home screen and use it full screen, like any other app on the phone
- **06.29** · The Back button now closes whatever is open over the chat, such as a window or a menu, before leaving the chat
- **06.28** · Following a link from a window opened over the chat now takes you to the new page properly, without the Back button seeming stuck

### Accessibility

- **06.27** · With a keyboard you can reach the message area, which is announced by the chat's name, and page through it without losing your place
- **06.26** · Loading more group members keeps your place, and in Safari the list no longer jumps away before your click lands
- **06.25** · The buttons on messages are larger, stay visible on touch screens and stop moving if your device asks for less motion
- **06.24** · Keyboard users keep their place while editing and saving group details and while using the invite link sliders
- **06.23** · The privacy settings can be worked with the arrow keys and closed with Escape
- **06.22** · With a keyboard, the Menu key or Shift and F10 opens the menu of a chat in the list

### Languages

- **06.21** · Fixed the German heading of chat information and the Indonesian wording for the default background and reset
- **06.20** · Confirmation questions and upload errors are now written in plainer English
- **06.19** · In the language list you can type the first letters of a language to jump to it
- **06.18** · Long language names are no longer cut off in the language box on narrow screens

### Speed

- **06.17** · Opening and scrolling very long chats takes less work
- **06.16** · Long sessions in the Chrome browser use less memory
- **06.15** · Pages now open and respond faster
- **06.14** · Saving something no longer holds up reading your chats

### Hosting

- **06.13** · Pages you already have open keep working while a new version is being published
- **06.12** · Whoever runs the chat can use their own program file for the chat pages, or none
- **06.11** · Upgrade: the chat now works only with an SQLite database, so switch to it before updating, and data in other databases is left untouched
- **06.10** · Upgrade: for voice and video messages, copy your changed chat, message box and video screens again together with the program files and rebuild the styles
- **06.09** · Upgrade: undoing the database update that added online status deletes that data
- **06.08** · Upgrade: reload pages that were left open during the update
- **06.07** · Upgrade: check the upload size limits of your server, because several files are now sent together
- **06.06** · Upgrade: screens you had copied need copying again together with the program files to get the faster redrawing

### Behind the scenes

- **06.05** · Screen programming was moved out of the pages into separate files that are checked when the program is built
- **06.04** · The code that sets how the chat looks was gathered in one place and tidied
- **06.03** · The chat now uses a single way of storing its information, with a check that keeps it so, and made-up sample conversations were added for people who develop it

## 2026-12-26

### Chats

- **06.02** · The top of a chat and its buttons now change at once when your rights or the chat's settings change
- **06.01** · If a message disappears while you edit or react to it, it leaves the chat and the chat list preview, and your unsent text stays
- **06.00** · If you accept a message request in another tab, this one catches up, even without live delivery
- **05.99** · A group where you may no longer write loses its message box even when no new message appears
- **05.98** · If something briefly covers the end of a chat, a new message still appears and you keep your place
- **05.97** · Scrolling up and down a long chat keeps the message you are looking at in place, even while pictures are still loading
- **05.96** · Starting a private chat now finds the chat or waiting request you already share instead of making a second one, also on sites with several kinds of accounts
- **05.95** · Messages that arrive while the end of a chat is out of view are now picked up when you come back to it
- **05.94** · Text you type while your previous message is still sending is no longer lost
- **05.93** · Pressing Enter while editing a message now saves it just once
- **05.92** · If you lose access to one chat, only the windows that belong to that chat are closed
- **05.91** · After your connection drops, messages you have not actually seen yet stay marked as unread
- **05.90** · Messages missed while the connection was down are now filled in before newer ones are shown, so no gap is left in the chat
- **05.89** · Sending a like now either works completely or not at all, so a chat is no longer left half updated

### Chat list

- **05.88** · Searching the chat list no longer leaves you at the bottom of the new results
- **05.87** · Chats that no longer match your search drop out as you load more, even on the last page
- **05.86** · A chat list sorted in the site's own order no longer skips chats after every loaded chat was deleted
- **05.85** · The number of message requests and the heading and buttons of the chat list now update by themselves
- **05.84** · Messages brought in from elsewhere without a date stay readable in the chat list
- **05.83** · Older chats are added to the list bit by bit as you scroll, and your place is kept when the list changes
- **05.82** · The chat list now holds on to your search, the chat you have open and your place more reliably
- **05.81** · The preview under a chat or a message request now always shows its truly newest message
- **05.80** · Unread counts are now worked out from the whole chat history, so they stay correct when only part of a chat is loaded

### Groups

- **05.79** · A group description made of just a zero is now shown
- **05.78** · A group without a photo now shows the group icon
- **05.77** · The menu of actions for a member is no longer cut off in the member list
- **05.76** · If someone you picked for a group is no longer available, they are taken off your selection and you are asked to check it before continuing

### Media and files

- **05.75** · A photo or video that was removed meanwhile also leaves the open viewer
- **05.74** · If a chosen file is not allowed, you can remove it and keep your unsent text

### Search

- **05.73** · Searching for people now shows only accounts that really match, and none when the site has not said what people can be searched by

### Privacy

- **05.72** · Typing notes and online status stay within the chat area they belong to, and a late signal no longer shows a status that is private
- **05.71** · Other people in the chat cannot see your email address

### Security

- **05.70** · Attachments are now checked to be genuine uploaded files before they are accepted
- **05.69** · The chat now checks what is sent to it more carefully and refuses anything that does not belong
- **05.68** · An open chat or group joining screen now keeps checking that you are still allowed to be there
- **05.67** · Group admins can now create only a limited number of invite links each minute
- **05.66** · Member lists and join requests now load only a limited number of people at a time
- **05.65** · Every chat window now checks your access before it opens, and stays with the chat and chat area it was opened for
- **05.64** · Attachments can be downloaded only by someone signed in to the chat area they belong to
- **05.63** · Group windows now check your rights again on every action you take
- **05.62** · A group invite link now works only for the group and chat area it was made for

### Accounts and sign-in

- **05.61** · New accounts now confirm their email address before they can use the chat. The link in the email takes you straight to your chats
- **05.60** · If the confirmation email does not arrive, you can ask for the link to be sent again

### Profile

- **05.59** · When you change your name or photo from the chat list, your own chat row and its heading show it at once
- **05.58** · An older window left open can no longer overwrite your newer name or photo
- **05.57** · A simple placeholder is shown while a new profile photo is loading
- **05.56** · You can now add a profile photo, then move and zoom it into place before saving
- **05.55** · Replace or remove your profile photo, and undo the change before you save it
- **05.54** · Profile photos can be JPEG, PNG or WebP pictures of up to 8 MB
- **05.53** · You can now change your display name in the settings

### Settings

- **05.52** · Your chat settings are remembered in this browser, and chat boxes built into other pages keep the site's own look
- **05.51** · New chat settings let you change the size of message text, with a live preview
- **05.50** · Pick a chat background: Default, Mint, Sky, Dusk or Peach
- **05.49** · One button puts the chat settings back to their standard look
- **05.48** · Pressing Escape can now close an open list without clearing your search in the settings
- **05.47** · There is a new settings window, shown in the middle of large screens, filling the whole screen on small ones and staying inside a chat box built into another page
- **05.46** · Search the settings to find an option quickly
- **05.45** · A link can now take you straight to a particular setting

### Interface

- **05.44** · Whoever runs the chat can restyle text fields, sliders, scroll bars and the settings window with their own colours
- **05.43** · Choose a light or dark look, or follow your device, separately on each device you use

### Phones

- **05.42** · The button that loads more chats keeps its size while it loads

### Accessibility

- **05.41** · The language box in settings no longer animates if your device asks for less motion
- **05.40** · Screen readers now announce new messages as they arrive
- **05.39** · When you use the keyboard, you can now clearly see which chat or button is selected
- **05.38** · Screen readers can now tell you about unread messages, the new chat button and the headings on the page
- **05.37** · When you go back from a section of the settings or from a search result, the keyboard returns to the place you came from
- **05.36** · You can move around the settings window with the keyboard

### Languages

- **05.35** · The language list on a computer opens with whole rows around the chosen language, while phones keep their own menu
- **05.34** · A language you picked yourself now wins over the one saved in your profile
- **05.33** · Messages saying that something is not allowed, and warnings about uploads, now appear in your own language
- **05.32** · Where the emoji picker has no translation for your language, it now shows English
- **05.31** · Country flags in the language list now also show on computers and phones that have no flag symbols of their own
- **05.30** · If your browser uses a regional language, such as Mexican Spanish, the matching language is now chosen
- **05.29** · The dates on invite links are now written in your chosen language
- **05.28** · The chat itself is now translated into all 26 languages, along with the sign-in pages and settings
- **05.27** · Sign-in pages and settings now offer 26 languages, picked from a list with country flags
- **05.26** · The languages are Chinese (Simplified), Czech, Danish, Dutch, English, Finnish, French, German, Hindi, Hungarian, Indonesian, Italian, Japanese, Korean, Latvian, Lithuanian, Polish, Portuguese, Romanian, Russian, Slovak, Spanish, Swedish, Turkish, Ukrainian and Vietnamese
- **05.25** · The chat itself can now also be read in Czech, Polish and Ukrainian, besides English, French, German, Lithuanian, Russian and Turkish

### Speed

- **05.24** · The chat list redraws and sends less when chats change, arrive or are no longer yours
- **05.23** · The total number of unread messages is worked out faster
- **05.22** · The chat's program is bundled into one file on your own site, shared by all chat windows on a page
- **05.21** · The chat list keeps only a limited number of chats on screen, so it stays quick even when you have very many
- **05.20** · Long chats now keep only about fifty messages on screen at a time, so reading far back no longer slows them down
- **05.19** · Replying, attaching files, searching and receiving messages feel smoother, because only the part of the screen that changed is redrawn
- **05.18** · Chats, groups, search and invitations now load faster

### Administration

- **05.17** · The administrators' chat area opens only for accounts listed as administrators

### Hosting

- **05.16** · Upgrade: run the new database update that makes group member lists and join requests faster
- **05.15** · Upgrade: the program files moved to a new folder, so refresh the file lists, clear the saved screens and rebuild after updating
- **05.14** · Upgrade: copy your changed settings and profile picture screens and texts again and rebuild the styles; the settings need no database change
- **05.13** · Upgrade: editing profile photos on the site needs the picture add-on of PHP on the server
- **05.12** · Upgrade: your own versions of the settings pages must run the built-in check that they replace
- **05.11** · Upgrade: your own versions of the chat and group joining screens may now have their own preparation step without running the built-in one
- **05.10** · Upgrade: your own programming that counted unread messages from those already on screen now reads the database instead
- **05.09** · Upgrade: copy the screens you changed again together with the program files and rebuild the styles, for the faster message list, the emoji picker and the new borders

### Behind the scenes

- **05.08** · The housekeeping task that clears out expired disappearing messages can now be run by whoever looks after the site
- **05.07** · The program's own files were reorganised and tidied, and working notes and checking tools were taken out of the published copy
- **05.06** · A technical check-up of the whole chat was written up, covering its speed and the way it stores information
- **05.05** · Deleting a chat is more reliable on sites that use long codes to tell chats apart

## 2026-12-25

### Chats

- **05.04** · Copying text, downloading files, editing and emoji reactions stay off until whoever runs the chat switches them on
- **05.03** · Edits and reactions reach other people's screens as they happen, where live delivery is switched on
- **05.02** · Updates of open screens are on by default and happen at most once a second, and whoever runs the chat can slow them down or switch them off
- **05.01** · Saving a message no longer spoils unusual extra details stored with it
- **05.00** · Group invitations shown in messages keep up with the group's current name and details
- **04.99** · Accepting a message request no longer shows a 'busy' notice when the request was in fact accepted
- **04.98** · Opening a chat's details no longer makes your next action fail on some sites
- **04.97** · Sending an attachment with only spaces typed no longer adds an empty message
- **04.96** · The 'busy' notice also replaces error pages when you answer a message request, create a chat or group, or save group settings
- **04.95** · If the message you are replying to is deleted, the chat keeps working and your text is sent without the quote
- **04.94** · An open group chat picks up a new name, picture, permissions or a change of your role without reloading
- **04.93** · Sending a message while you are reading older history marks the chat as read
- **04.92** · A deleted message that has replies stays marked as deleted, even if you had removed those replies from your own view
- **04.91** · When you have received a message request, you can jump to a quoted message before accepting
- **04.90** · A like, edit or invitation that fails no longer counts against the number of messages you may send before a request is accepted
- **04.89** · A message that arrives while you are reading older history stays unread until you get to it
- **04.88** · A message deleted for everyone now disappears straight away from other people's screens, wherever they are using the chat
- **04.87** · After jumping back to an older message, sending or receiving a message no longer leaves a hole in the history
- **04.86** · Accepting and rejecting the same message request at the same moment can no longer delete a chat that was accepted
- **04.85** · In a message request that is still waiting, deleting your own message with 'Delete for me' no longer removes it for the other person
- **04.84** · If deleting a chat fails partway, the next try can finish the job
- **04.83** · Sending a message in a request that is still waiting no longer fails in rare cases where its saved details are unusual
- **04.82** · Pressing Enter now sends attached files even when you have typed no text
- **04.81** · Pressing Enter no longer sends a message while you are still composing a character, for example when typing in Japanese or Chinese
- **04.80** · Messages are grouped afresh under each new date, so one day's messages do not run into the next
- **04.79** · A message can be up to 1,700 characters long, unless the site sets another length
- **04.78** · You can edit a message you have sent, and it is then marked 'edited'
- **04.77** · You can react to messages with emoji
- **04.76** · You can clear a chat's history or delete a chat on your side only, and the other person keeps their copy
- **04.75** · You can copy the text of a message from its actions menu
- **04.74** · Already there: private one-to-one conversations between people who have an account on the site
- **04.73** · Already there: you can write notes to yourself in your own chat, using 'Message Yourself'
- **04.72** · Already there: you can reply to a particular message, and a short quote of it is shown with your reply
- **04.71** · Already there: you can delete a message with 'Delete for me' or 'Delete for everyone'
- **04.70** · Already there: messages are arranged by day, with 'Today' and 'Yesterday' labels
- **04.69** · Already there: new messages appear by themselves, without reloading the page, where the site has live delivery switched on

### Chat list

- **04.68** · What you typed in the chat list search stays in place when you open a chat
- **04.67** · When a group gets a new name or photo, the chat list of its members updates by itself
- **04.66** · The chats you have already loaded stay in the list when it refreshes, instead of going back to the first ten
- **04.65** · Already there: a list of your conversations with a search box, marks for unread messages and a 'Load more' button

### Groups

- **04.64** · Join requests left behind a reset or cancelled invite link can only be dismissed
- **04.63** · The 'Load more' button stays even after every member shown has been removed
- **04.62** · If a new group photo cannot be saved, the group keeps its old one
- **04.61** · If a group is deleted while its join window is open, you are told it was not found instead of seeing an error
- **04.60** · The banner about join requests no longer appears in groups that do not need approval
- **04.59** · If you stop being an admin, admin windows you still have open close by themselves
- **04.58** · Member, past member and banned lists, join requests, invite links, permissions and the join window update by themselves
- **04.57** · Open group information now updates by itself when someone else changes the group, where live updates are available
- **04.56** · The group description is saved once, when you leave its box, and the tick button just closes it
- **04.55** · Deleting a group also removes its photo and its invite links
- **04.54** · Removing a group's photo now deletes the picture file as well
- **04.53** · Members whose account was deleted show as 'User', no longer break the member list, and can still be removed, banned or unbanned
- **04.52** · An invite link that was cancelled, has expired or is used up can no longer be sent to anyone
- **04.51** · Each group keeps a single main invite link, even when two are requested at the same moment
- **04.50** · 'Reset Link' now switches off every earlier main link
- **04.49** · When the same join request is handled or sent twice at the same moment, the actions now take turns instead of clashing
- **04.48** · Approving or rejecting someone's join request settles all of that person's waiting requests for the group
- **04.47** · Banning a member at the very moment they rejoin no longer gives a muddled result
- **04.46** · If the site is too busy to save a group action, a short 'busy' notice appears instead of an error page, and 'Accept All' carries on with the other requests
- **04.45** · Loading more members no longer skips anyone after somebody was removed or changed role
- **04.44** · Saving a group's name no longer overwrites its description
- **04.43** · Group details show the up-to-date number of members after someone joins
- **04.42** · Making someone a group admin, or taking the role away, from an out-of-date window no longer does the opposite of what you chose
- **04.41** · The sliders that set how long an invite link lasts and how many people can join with it now respond properly
- **04.40** · The window for joining a group keeps showing the right number of members after you use its buttons
- **04.39** · What you type in the group description is saved when you leave the box, which had stopped working
- **04.38** · A group holds up to 50 people, counting the owner, unless the site sets another number, and the limit applies to every way of joining
- **04.37** · A group can be deleted once all its other members have been removed
- **04.36** · While message requests are on, you can add to a group only people you already chat with, and others can still join through an invite link
- **04.35** · When you send an invite link to several people and some are skipped, you are told both how many got it and how many did not
- **04.34** · Already there: you can create a group with a name, description and photo, and add people to it
- **04.33** · Already there: groups have an owner and admins: the owner can make or dismiss admins, and the owner and admins can remove or ban members
- **04.32** · Already there: a group keeps lists of past and banned members, and a ban can be lifted
- **04.31** · Already there: you can leave a group you belong to
- **04.30** · Already there: group permissions decide who may edit the group details, send messages, add members and share the invite link, and whether new members need approval
- **04.29** · Already there: each group has a main invite link, and extra links can be made that expire after an hour, a day or a week, or allow only a set number of joins
- **04.28** · Already there: invite links can be copied, shared, sent to someone in a chat, reset or cancelled
- **04.27** · Already there: whoever opens an invite link sees the group first, then joins or asks to join if approval is needed
- **04.26** · Already there: admins can accept or reject requests to join, one at a time or all at once

### Media and files

- **04.25** · A site's own rule for allowing attachments is now followed, whether it covers all of them, only photos and videos or only other files
- **04.24** · When a file fails to upload, you see a message saying so instead of one that made no sense
- **04.23** · Choosing a photo or video that cannot be previewed, such as some phone formats, or a group photo that is not a picture, no longer causes an error
- **04.22** · If a smaller copy of a picture cannot be made, the original picture is shown
- **04.21** · Where the site turns this on, pictures in messages and group photos are shown as smaller copies that load faster, and the original can still be downloaded
- **04.20** · Pictures in messages take their own shape, without empty bars around them, when their size is known
- **04.19** · You can download a photo or file straight from its message
- **04.18** · A file you attach is now checked against the size limit for files, not the one for photos and videos
- **04.17** · Already there: you can attach photos, videos and other files to messages and look them over before sending

### Search

- **04.16** · Searching group members for '0' now filters the list
- **04.15** · An extremely long search now finds nothing instead of causing an error
- **04.14** · Search ignores capital and small letters in every alphabet, not only English, so 'zoë' finds 'ZOË'
- **04.13** · The percent sign and underscore typed into a search now find those characters instead of matching almost anything
- **04.12** · Searching for people no longer fails when a very large number of people match

### Notifications

- **04.11** · When a notification is tried again, people who already got it are not notified twice
- **04.10** · If sending a notification or delivering a message live fails for a moment, it is tried again a few times, while lasting errors stop at once
- **04.09** · A message that has waited more than a minute no longer sends a late notification
- **04.08** · New message notifications keep working after you move between pages of the site
- **04.07** · New switches in Settings turn all notifications off, and turn their sound and vibration on or off
- **04.06** · Already there: your browser can notify you about new messages, on sites where this is set up

### Privacy

- **04.05** · Records of failed background work never contain the text of your messages
- **04.04** · Smaller copies of pictures are turned the right way up and carry none of the hidden information stored in the original photo
- **04.03** · The message request limit and the waiting time after a rejection apply everywhere in the chat, using the strictest setting
- **04.02** · Each signed-in person gets every page in their own language and colours, with their own notification setup
- **04.01** · The chat's fonts and emoji now come from the site itself, so your browser no longer contacts outside services to show them
- **04.00** · A new read receipts switch lets you stop sharing with other people the time you last read a chat
- **03.99** · Until you accept a message request, its attachments and the pictures on group invitations are hidden, and its files cannot be downloaded
- **03.98** · Someone whose request you have not yet accepted can send only a few messages, three unless the site sets another number
- **03.97** · After you reject a request, that person must wait before sending you a new one, seven days unless the site sets another time
- **03.96** · Already there: a first message from someone new can arrive as a message request, which you 'Accept' or 'Reject' before you reply, with separate lists of requests you received and sent
- **03.95** · Already there: a privacy switch decides whether other people may add you to groups

### Security

- **03.94** · Only the site decides which page the chat takes you to next
- **03.93** · Group names and descriptions are accepted only as ordinary text within the length limits
- **03.92** · Someone removed from a group stops seeing new messages and edits, even in a chat they still have open
- **03.91** · Member and request lists are shown only to people who currently have the right to see them
- **03.90** · Information held by open pop-up windows stays on the site and is not handed to the browser
- **03.89** · Any extra access rules set by the site are checked on every action
- **03.88** · A group's member count and the details behind an invitation are controlled only by the site
- **03.87** · Where the site has switched off new chats or new groups, they cannot be started at all
- **03.86** · A message is always shown exactly as its sender typed it
- **03.85** · Side panels accept only what the site itself has set up
- **03.84** · Outside software the chat is built on was updated, and only versions without known security problems are accepted
- **03.83** · People who are not allowed to open a file cannot even find out whether it exists
- **03.82** · The message limit and hidden files of message requests stay protected everywhere in the chat
- **03.81** · The choice to add people with an invite link is offered only to those who are allowed to share the link
- **03.80** · Managing invite links and join requests, and deleting a group, are open only to people the group's rules allow
- **03.79** · Your browser receives only what you are meant to see: hidden details about other people and about stored files stay on the site
- **03.78** · Photos, files and likes can be sent only where the site allows them
- **03.77** · Only people the group's rules allow can make or dismiss admins, remove or ban members, change permissions or delete the group
- **03.76** · People who were removed, banned or muted, or who have left a group, cannot post in it, even from a page they still have open
- **03.75** · A group admin's right to delete messages stays inside their own group
- **03.74** · A group's member list, and its name in the chat list, are visible only to its members
- **03.73** · A group's name, description and photo can be changed only by admins, or by members when the group allows it
- **03.72** · People who are not allowed to use the chat are kept out of all of it, including live updates
- **03.71** · Pop-up windows and side panels open only the chat's own screens
- **03.70** · Profile pictures are only ever treated as pictures
- **03.69** · A join request cannot be approved once its invite link is cancelled, expired or used up, and two people cannot both take the last place on a link
- **03.68** · There is now a limit on how many new chats, groups, invite links and joins one person can make each minute
- **03.67** · The site can now require that files sent in messages are opened only by the people in that chat
- **03.66** · Chats can be deleted only where the site allows it
- **03.65** · Message request limits cover everything a person can send, including invite links and likes

### Accounts and sign-in

- **03.64** · A new sign-in page with email, password and a 'Remember me' box
- **03.63** · You can create your own account on a new registration page
- **03.62** · If you forget your password, you can reset it through a link sent by email
- **03.61** · You can sign out of your account
- **03.60** · A button shows or hides the password as you type it

### Profile

- **03.59** · Already there: your own profile is shown in Settings

### Settings

- **03.58** · Already there: a Settings screen lets you choose whether to be notified about direct messages and group activity, and whether the message text is shown in the notification

### Interface

- **03.57** · Settings switches, reaction and member buttons, 'Load more', new chat results and 'Reset Link' cannot be pressed again while they are working, so a double click cannot repeat or undo the action
- **03.56** · The small chat window inside a page no longer breaks when it refreshes with a chat and the emoji picker open
- **03.55** · The chat details panel stays open when a new message arrives or the group is renamed
- **03.54** · The close and back buttons in the settings, message request and invite link windows work and respond at once
- **03.53** · Picking an emoji adds it once and leaves the cursor right after it
- **03.52** · Short error notices are now shown in red
- **03.51** · Chat screens, side panels and pop-up windows are lined up better, with centred titles and long names neatly shortened
- **03.50** · The small chat window inside a page shows one or two columns depending on its own width
- **03.49** · The site has a new logo and browser tab icon
- **03.48** · Already there: an emoji picker sits next to the message box
- **03.47** · Already there: the chat follows your device's light or dark appearance
- **03.46** · Already there: the chat can be used as full pages or as a small chat window placed inside another page

### Phones

- **03.45** · The buttons for message actions are visible on touch screens

### Accessibility

- **03.44** · White text on buttons, on your own solid bubbles and on the cards inside them now sits on a darker shade, so it is easier to read
- **03.43** · Buttons stay easy to read when the pointer is over them
- **03.42** · Faded text, buttons, error messages and hints in empty boxes have stronger colours, so they are easier to read in light and dark appearance
- **03.41** · Chat rows, the chat title, video controls and file choosers can be used with the keyboard, and you can see which one is selected
- **03.40** · When a pop-up window or side panel opens, the keyboard stays inside it and returns to where you were after it closes
- **03.39** · Screen readers now say the names of picture buttons, search boxes, switches and the message box, and read out short notices
- **03.38** · The buttons for message actions can be reached with the keyboard

### Languages

- **03.37** · The chat and the sign-in pages are now available in Russian and Lithuanian
- **03.36** · The email for resetting a forgotten password is also written in Russian and Lithuanian
- **03.35** · Messages in the banned list and the invite link list, and the titles of chat pages, are translated too
- **03.34** · Refusal messages, confirmation questions and notices that were always in English now appear in German, French and Turkish too
- **03.33** · Already there: the chat is available in English, German, French and Turkish

### Speed

- **03.32** · Looking up invitations, messages and reactions is quicker
- **03.31** · Live updates wait while the tab is hidden and catch up when you come back to it
- **03.30** · Typing the name of a new invite link no longer reloads the window each time you pause
- **03.29** · Chats send noticeably less data to your device, which helps on slow connections
- **03.28** · Saving a group name or removing its photo refreshes only the chat and the chat list, not the whole screen
- **03.27** · Banning a member, 'Accept All' and 'Reject All' finish with less reloading
- **03.26** · An open chat no longer redraws itself when an update changes nothing on the screen
- **03.25** · Member lists, searching for people and the banned list stay quick even when they are very long
- **03.24** · Chats with a long history and large groups load faster
- **03.23** · Downloading a file no longer redraws the chat

### Hosting

- **03.22** · Sign-in pages and chat features stay switched on after the site is prepared for live use
- **03.21** · Upgrade: the site now needs version 13.47 or newer of the web software the chat is built on and version 4.4.13 or newer of its screen software, and older major versions are no longer supported
- **03.20** · Upgrade: publish the chat's program files once after updating, or the emoji picker stays empty, because the emoji and fonts now come from your own site
- **03.19** · Upgrade: screens you had copied keep loading emoji and fonts from outside services until you copy them again
- **03.18** · Upgrade: the old style file was replaced by a new one, so change the line of your style sheet that loads it, or building your site will fail
- **03.17** · Upgrade: if you keep your own style file, tell the chat settings where it is, and if you run the installer again keep your own settings when it offers to replace them
- **03.16** · Upgrade: clear the saved copies of the screens and rebuild the styles after updating
- **03.15** · Upgrade: screens you had copied and changed keep the old look and behaviour until you copy them again
- **03.14** · Upgrade: if you keep your own copies of the language files, add the new texts to them
- **03.13** · Upgrade: run the new database updates, which make big chats much faster but take time and pause writing on large histories, so check your existing setup and choose a quiet moment
- **03.12** · Upgrade: undoing the database updates can delete data, including every reaction, and older copies of them could remove your own speed-up entries of the same name, so check before undoing
- **03.11** · Upgrade: to use emoji reactions, run their database update before you switch them on
- **03.10** · Upgrade: attachments and the like button now have to be switched on for a chat area, or sending them is refused
- **03.09** · Upgrade: if your site has its own rules for managing groups, they now decide these actions and can allow them as well as refuse them
- **03.08** · Upgrade: somebody other than the owner who is allowed to delete a group can now do so once the other members have left
- **03.07** · Upgrade: your own programming that adds members or sends messages is now held to the group size and message length limits, so raise them if your screens allow more
- **03.06** · Upgrade: if you extended the chat's screens, check them: many values can no longer be changed from the browser and some steps no longer hand back their results
- **03.05** · Upgrade: your own versions of chat screens that replace a built-in step may stop reacting to some signals until you declare those reactions again
- **03.04** · Upgrade: your own versions of the chat and group joining screens must run the built-in preparation step that they replace
- **03.03** · Upgrade: if you edited parts of the chat screens to receive your own values, pass them under new names, because the program now fills in the old names itself
- **03.02** · Upgrade: those screen parts, such as the message list, the message box and the top of a chat, can no longer be reused inside your own unrelated screens
- **03.01** · Upgrade: your own programming that works with stored details, file downloads, invite links or background tasks may need adjusting, because some names and inputs changed
- **03.00** · Upgrade: your own record types must not add fields called typed_data or typed_meta, which the chat now uses
- **02.99** · Upgrade: screens of yours that show a group's members in the chat list, the join window or the invite page now load them only when first used
- **02.98** · Upgrade: your own values that replace the chat's fixed ones must now be of the same type, or the site will not start
- **02.97** · Upgrade: access rules that your site attaches to the chat now also run on every action in an open page, so a rule that refuses or redirects does so at once
- **02.96** · Upgrade: if your site saves its list of page addresses in advance, build that list again after updating
- **02.95** · Upgrade: a file somebody may not open now answers "not found" instead of "forbidden", so change any custom code or check that expected the old answer
- **02.94** · Upgrade: if you add your own New chat or New group button, switch that action on for the chat area, because the windows are now refused without it
- **02.93** · Upgrade: when two people act on the same request at the same moment, the second one now gets a "not found" answer
- **02.92** · Upgrade: only messages that the program itself marked are treated as encrypted, so a message that lost that mark shows as scrambled text until the mark is restored
- **02.91** · Upgrade: your own programming that made or dismissed group admins with one on and off step must now use the separate make and dismiss steps
- **02.90** · Upgrade: notifications for messages older than a minute are now dropped, so make sure the program that runs background tasks is working
- **02.89** · Upgrade: your own programming that waited for the whole screen to refresh after a group was renamed or its photo removed no longer receives that signal
- **02.88** · Upgrade: the old upgrade and activation commands were removed
- **02.87** · Upgrade: smaller picture copies stay off until you switch them on and install the extra picture tool on the server, and those pictures are then delivered by the program itself
- **02.86** · Upgrade: files and records left over from groups deleted before this update are not cleaned up
- **02.85** · Upgrade: sending and chat opening limits are now counted separately for each kind of account
- **02.84** · Upgrade: the optional record conversion command now reports failure when a database table still needs rebuilding, and no longer changes anything by itself
- **02.83** · Upgrade: if you use your own colours, check that text stays easy to read, and note that shades you did not give are now mixed from your main colour
- **02.82** · Upgrade: updates of open screens need live delivery and the background task runner to be working
- **02.81** · Upgrade: if you work on the chat's code, the old demonstration folder is gone and the program now runs from the main folder with the usual commands
- **02.80** · Upgrade: an existing demonstration database has to be changed to use the new account names

### Behind the scenes

- **02.79** · Notes about the day's work were written, along with a repeatable way to measure how fast the chat is
- **02.78** · The way chat information is stored, prepared and checked was simplified
- **02.77** · The program was moved to newer versions of the software it is built on, and the move was planned and checked
- **02.76** · Page layouts and styles were reorganised to be easier to maintain, and the program was set up to run as a complete site whose own files are left out of the released package

## 2026-07-19

### Chats

- **02.75** · New message requests: when someone starts a private chat with you, it can wait for your approval before you reply. Whoever runs the chat decides whether this is used
- **02.74** · Open a waiting request to read what was sent, then choose Accept or Reject at the bottom of the chat. You can reply once you have accepted
- **02.73** · If you started the chat, a notice tells you the request is still waiting and that the other person can read it before joining
- **02.72** · Message requests and their answers appear on screen as they happen, without reloading the page
- **02.71** · Text inside message bubbles is clearer, and long messages wrap more neatly
- **02.70** · Message bubbles have softer background colours
- **02.69** · Photos, videos and files sit more tidily inside messages
- **02.68** · The date heading stays in view while you scroll through a conversation
- **02.67** · Your own messages are now written in normal weight instead of heavier text, while messages from other people look as before
- **02.66** · Fixed display mistakes in the message area of a chat
- **02.65** · Fixed the way attached photos and videos are drawn in a chat
- **02.64** · Fixed the way message dates are written

### Chat list

- **02.63** · A new Requests window, opened from the chat list, sorts message requests into Incoming and Sent, so you can see who is waiting for you and whom you are waiting for

### Groups

- **02.62** · You can now join a group with an invite link, if whoever runs the chat turns invite links on. The page it opens shows the group and a button to join, or to ask to join
- **02.61** · A group has a main invite link that admins can copy or reset, and members can be allowed to copy and send it too
- **02.60** · Admins can make extra invite links and choose how long each one lasts (an hour, a day, a week or for ever) and how many people may join with it (1, 10, 50, 100 or no limit)
- **02.59** · Admins can revoke an extra invite link so that it stops working
- **02.58** · An invite link can be sent straight to people in a chat, where it appears as a group invitation with a View group button
- **02.57** · The page for each invite link shows who made it, how often it has been used and when it expires
- **02.56** · Fixed the invite link buttons, including copying a link
- **02.55** · Fixed invite links sending you to the wrong place
- **02.54** · Groups can require approval: people who open a link send a join request and see that it is waiting, instead of getting in at once
- **02.53** · Admins have a new Join Requests screen where they can add or dismiss people one by one, or accept or reject everyone at once
- **02.52** · A banner in the group chat tells admins when people are waiting to join, and it can be closed
- **02.51** · Fixed problems when approving people who asked to join a group
- **02.50** · Admins have a Past Members list showing who left the group, who was removed and who was banned
- **02.49** · Admins can ban someone from a group, so that the person cannot come back through an invite link
- **02.48** · Admins can see the list of banned members and lift a ban, after which the person can join again with an invite link
- **02.47** · The screens for members, invites, join requests and group permissions are tidier
- **02.46** · Fixed the menu that opens for a group member
- **02.45** · Fixed removing a chosen person from your selection after you had searched for people
- **02.44** · Fixed permission errors that could appear when changing who is in a group

### Media and files

- **02.43** · Photos and videos are shown in a richer way, in a shape that suits whether they are tall or wide
- **02.42** · Attached files now show more about themselves, such as their size

### Notifications

- **02.41** · In Settings you can switch notifications for new private messages on or off
- **02.40** · Notifications for group activity can be switched on or off separately from private messages
- **02.39** · You can choose whether a notification shows the message text or only says that someone sent a message

### Privacy

- **02.38** · In Settings, under Security & Privacy, you can stop others from adding you to groups. People then cannot find you when adding members, or add you
- **02.37** · A private chat now respects the rules about who may message whom, and says that messaging is unavailable when you cannot write to that person

### Security

- **02.36** · Message text can be kept encrypted where it is stored, if whoever runs the chat turns this on
- **02.35** · Attached files are now downloaded through protected links

### Settings

- **02.34** · A new Settings area, opened from the chat list, holds your choices for Notifications and for Security & Privacy. It appears when whoever runs the chat turns it on

### Interface

- **02.33** · Whoever runs the chat can choose between a soft tint and a solid colour for your own message bubbles
- **02.32** · Fixed the background flashing when you move between pages
- **02.31** · Screens that have nothing to show yet, such as an empty chat list, look more polished

### Languages

- **02.30** · The new group screens are translated

### Speed

- **02.29** · The chat list no longer refreshes when there is no need
- **02.28** · Chats, including a chat box built into another page, feel steadier and more responsive

### Hosting

- **02.27** · Upgrade: version 10 of the web software the chat is built on is no longer supported

### Behind the scenes

- **02.26** · More setup choices for whoever runs the chat, such as where its pages are found, which conversations are listed, which actions messages offer and how people are searched for
- **02.25** · Installing the chat, setting up notifications and connecting it to a website's own user accounts is clearer and safer
- **02.24** · Updated the software underneath and dropped one old version of it, added checks and guides for contributors and fixed several internal errors

## 2026-04-09

### Chats

- **02.23** · Email addresses and web links written in messages are recognised more reliably
- **02.22** · Messages keep your spaces and line breaks the way you typed them
- **02.21** · A message deleted for everyone no longer comes back
- **02.20** · Other people no longer get a "not found" error after a message is deleted for everyone
- **02.19** · Opening a chat scrolls more smoothly
- **02.18** · The view stays steady while older messages load

### Chat list

- **02.17** · The chat list stays steady while more chats load
- **02.16** · Unread markers stay correct and update by themselves in every chat list you have open
- **02.15** · The search box in the chat list is spaced better

### Groups

- **02.14** · In a group's member list, opening one person's menu now closes the previous one instead of piling menus on top of each other

### Languages

- **02.13** · Date headings between messages are shown in your language
- **02.12** · Times that say how long ago something happened are shown in your language

## 2026-04-06

### Chats

- **02.11** · Web links typed in a message can now be clicked
- **02.10** · In a chat box built into another page, the side panel stays open when the chat refreshes
- **02.09** · Fixed how the buttons for message actions look

### Chat list

- **02.08** · Chats in the list show an unread badge that updates by itself
- **02.07** · Whoever runs the chat can choose how unread chats are marked, for example with a dot or a number

### Media and files

- **02.06** · A message whose photo, video or file is missing no longer causes an error

### Hosting

- **02.05** · Upgrade: the setting that controls how links are recognised in messages has a new name

### Behind the scenes

- **02.04** · Whoever runs the chat can choose which web link endings are recognised, and the related setting was renamed

## 2026-03-27

### Media and files

- **02.03** · Uploading a file now finishes properly
- **02.02** · Attached pictures are still recognised and shown as pictures

### Interface

- **02.01** · The colour choices for dark mode were refreshed
- **02.00** · Pop-up windows and side panels now appear in the right order on top of each other
- **01.99** · Scrolling behaves properly while a pop-up window or side panel is open
- **01.98** · Fixed the background colour of the send message button

### Behind the scenes

- **01.97** · Made ready for a newer version of the software underneath, added ways to adjust the frame of the built-in chat box and tidied internal code

## 2026-03-24

### Chat list

- **01.96** · Whoever runs the chat can give the chat actions their own icons
- **01.95** · Fixed icons and buttons that were drawn wrongly among the chat list actions
- **01.94** · Fixed the link in the chat list that takes you back to the home page
- **01.93** · The chat list is smoother when it loads more chats and redraws
- **01.92** · Load more no longer skips or repeats chats in the list

### Interface

- **01.91** · The chat box built into another page and the side bar behave better on large and small screens

### Phones

- **01.90** · On phones and in the built-in chat box, the controls for going back and returning to the home page are better
- **01.89** · The buttons at the top of the screen and their pop-up hints now respond properly to touch

### Accessibility

- **01.88** · Screen readers and other assistive tools can use the hints on the top buttons more easily
- **01.87** · Moving through the top buttons with the keyboard works better

### Behind the scenes

- **01.86** · More setup choices, including where files are stored, and extra checks on loading long lists

## 2026-01-30

### Chats

- **01.85** · A chat box built into another page opens and closes more reliably, without trying to close twice

### Hosting

- **01.84** · Upgrade: from this release on, the chat works with version 4 of the screen software it is built on

### Behind the scenes

- **01.83** · Added support for a newer major version of the software underneath and updated the internal checks

## 2026-01-29

### Chats

- **01.82** · General fixes make chats more stable

### Hosting

- **01.81** · Upgrade: the older release line 0.4 works with version 3 of the screen software and receives fixes only, no new features

### Behind the scenes

- **01.80** · Changed how the sender of each message is recorded, on an older release line that only receives maintenance
- **01.79** · Undoing that data change now restores the old sender information correctly

## 2025-12-24

### Security

- **01.78** · Chat pages now check more strictly who is signed in

### Behind the scenes

- **01.77** · Whoever runs the chat can now stop it from creating its pages automatically

## 2025-11-12

### Behind the scenes

- **01.76** · Added an option for whoever runs the chat to turn the automatic creation of chat pages on or off, also depending on a condition

## 2025-11-09

### Interface

- **01.75** · Fixed parts of the screen that looked wrong because of spelling mistakes in the styling

### Behind the scenes

- **01.74** · Took back a change to how records are stored and cut down unnecessary internal logging

## 2025-09-30

### Behind the scenes

- **01.73** · Added an upgrade tool for whoever runs the chat that changes how links between stored records are kept

## 2025-09-29

### Chats

- **01.72** · One website can now have separate chat areas, for example one for users, one for administrators and one for support

### Media and files

- **01.71** · Links to attached files now follow each chat area's rules about where files are kept and who can see them

### Search

- **01.70** · Each chat area can decide for itself how people are found when you search

### Notifications

- **01.69** · Notifications are now sent for the chat area the conversation belongs to

### Interface

- **01.68** · If a profile photo does not load, a default picture is shown instead

### Hosting

- **01.67** · Upgrade: run the upgrade command that moves your settings from the old single settings file into the new chat areas
- **01.66** · Upgrade: the chat's internal name changed, so run the upgrade command that renames it in an existing installation, then remove the old package
- **01.65** · Upgrade: several setting names changed, including those for file storage, long conversation codes, profile pictures and the add-on for user accounts, and the old names will stop working
- **01.64** · Upgrade: an optional upgrade command adjusts how existing records are linked, so that both ordinary and long record codes work

### Behind the scenes

- **01.63** · Setup moved from one settings file to the separate chat areas, with upgrade tools that keep existing choices
- **01.62** · Renamed several settings and internal names used by developers
- **01.61** · Added a tool for creating a new chat area and support for a newer version of the styling system

## 2025-09-28

### Chats

- **01.60** · New options for how emojis are offered when writing a message

### Groups

- **01.59** · Creating a group no longer flickers

### Interface

- **01.58** · Fixed the stand-in picture shown when someone has no profile photo

### Languages

- **01.57** · Translations were updated

### Behind the scenes

- **01.56** · First trial versions of the new setup with separate chat areas, with attachment and screen settings moved into it
- **01.55** · Added a tool for changing how records are numbered and fixed many upgrade problems

## 2025-09-26

### Chats

- **01.54** · Long messages now wrap onto new lines properly

### Languages

- **01.53** · The chat is now available in French
- **01.52** · Other translations were tidied up

## 2025-05-22

### Chats

- **01.51** · The close button now works in a chat box built into another page

## 2025-05-15

### Chat list

- **01.50** · Fixed a small mistake in how the chat list is drawn on screen

## 2025-05-04

### Media and files

- **01.49** · Links to attached files are created more reliably when files are saved

### Security

- **01.48** · The internal numbers used by the buttons on chat screens are now kept in scrambled form

### Behind the scenes

- **01.47** · A new setup can choose a different way of numbering conversations internally

## 2025-04-25

### Media and files

- **01.46** · Attached files work better with cloud storage, whether the files are public or private

### Interface

- **01.45** · Whoever runs the chat can set all its colours in one place
- **01.44** · The New group button now has the correct theme colour

### Behind the scenes

- **01.43** · Added a guide to colour themes, repaired links in the update history and repaired internal checks

## 2025-04-15

### Media and files

- **01.42** · Files kept in private storage can be opened through links that work only for a limited time, controlled by a new option
- **01.41** · Attachments are uploaded one file at a time, so sending files also works when they are kept in cloud storage

### Behind the scenes

- **01.40** · Tidied up the code and its internal notes

## 2025-03-30

### Behind the scenes

- **01.39** · Added support for a newer version of the styling system the chat uses

## 2025-03-29

### Groups

- **01.38** · Groups now have their own information page
- **01.37** · While creating a group, removing the chosen photo no longer sends off the form by mistake
- **01.36** · The group description box works again

### Search

- **01.35** · When you search for someone to start a new chat with and nobody is found, the screen now says so

### Languages

- **01.34** · Field labels and form error messages can now be shown in other languages

### Behind the scenes

- **01.33** · Reorganised some files, added more checks and took a first step towards a newer version of the styling system

## 2025-03-15

### Media and files

- **01.32** · Whoever runs the chat can choose where attached files are stored
- **01.31** · Links to attached files are built from the current storage place, so they no longer rely on an old saved link

### Behind the scenes

- **01.30** · Added checks for several kinds of file storage

## 2025-03-06

### Behind the scenes

- **01.29** · Made ready for a newer version of the software underneath

## 2025-03-04

### Notifications

- **01.28** · New messages can now appear as notifications on your device, once whoever runs the chat turns this on

### Behind the scenes

- **01.27** · Wrote instructions for setting up notifications

## 2025-02-17

### Chats

- **01.26** · The emoji picker now looks right when your device is set to dark mode

## 2025-02-16

### Chats

- **01.25** · The chat can now be placed on any page of a website as a chat box of its own

### Notifications

- **01.24** · Live notifications now reach the right person when different kinds of accounts chat with each other

### Security

- **01.23** · Only the people in a conversation can open its page

### Accounts and sign-in

- **01.22** · Whoever runs the chat can choose which kinds of sign-in the chat and its live updates accept
- **01.21** · Conversations between different kinds of accounts now work correctly

### Speed

- **01.20** · Conversations load faster

### Hosting

- **01.19** · Upgrade: a website that listened for the chat's live notifications has to use the new channel name, which now includes the kind of account
- **01.18** · Upgrade: if you had copied or changed the chat screens, copy them again and point to their new places, because the files were reorganised

### Behind the scenes

- **01.17** · Added a page layout option and a tool for copying the chat's screens, reorganised the files and improved the guides

## 2024-12-20

### Chats

- **01.16** · Fixed a mix-up where the chat could look you up in the wrong conversation

### Hosting

- **01.15** · Upgrade: clear the saved copies of the chat screens after updating, so that the changes take effect

### Behind the scenes

- **01.14** · Made the way records are linked to different kinds of accounts more consistent, with added checks

## 2024-12-16

### Chats

- **01.13** · Fixed an error that could appear on the chat screen

### Hosting

- **01.12** · Upgrade: clear the saved copies of the chat screens after updating, so that the fix for the chat screen takes effect

## 2024-12-11

### Chat list

- **01.11** · The dot that marks unread messages now shows up properly

### Hosting

- **01.10** · Upgrade: clear the saved copies of the chat screens after updating, so that the fix for the unread dot takes effect

## 2024-12-08

### Behind the scenes

- **01.09** · Added the open-source licence, a form for reporting problems and automatic choice of who reviews changes

## 2024-12-04

### Chats

- **01.08** · The chat now keeps track of what each person in a conversation has read

### Speed

- **01.07** · Chats load faster
- **01.06** · Loading looks smoother, with gentler transitions

### Behind the scenes

- **01.05** · Tidied the building blocks the chat depends on and updated the internal checks

## 2024-11-30

### Chats

- **01.04** · First release: private one-to-one chats where you can send, receive and read messages
- **01.03** · You can delete a whole conversation
- **01.02** · You can delete messages

### Groups

- **01.01** · Group chats, where several people can talk together

### Behind the scenes

- **01.00** · Set up the first storage for conversations and messages
