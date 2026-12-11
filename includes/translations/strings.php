<?php

defined( 'ABSPATH' ) || exit;

function evo_support_script_strings() {
	__( 'Agent connected', 'evo-support' );
	__( 'Create a key', 'evo-support' );
	__( 'Address', 'evo-support' );
	__( 'Every app connects to this address and signs in on this site. A key is for a tool that cannot sign in in a browser.', 'evo-support' );
	__( 'Needs WordPress 6.9 or later. Update WordPress to connect an agent', 'evo-support' );
	__( 'AI agents', 'evo-support' );
	__( 'Connect another agent', 'evo-support' );
	/* translators: %s: the name of an AI agent, as Claude Code */
	_x( '%s is connected', 'An AI agent', 'evo-support' );
	__( 'Name it', 'evo-support' );
	__( 'It may now work your chats as you allowed it. Give it a name of your own, or Disconnect to take that back at once.', 'evo-support' );
	__( 'Connected agents', 'evo-support' );
	__( 'Rename', 'evo-support' );
	/* translators: %s: the name of an AI agent */
	_x( 'Disconnect %s?', 'An AI agent', 'evo-support' );
	__( 'It is signed out at once, and it can no longer read or answer chats.', 'evo-support' );
	__( 'Its key stops working at once, and it can no longer read or answer chats.', 'evo-support' );
	__( 'Disconnect', 'evo-support' );
	__( 'Agent disconnected', 'evo-support' );
	/* translators: %s: the address of the app */
	_x( 'Signed in with OAuth, from %s', 'An app connected with OAuth: its host', 'evo-support' );
	__( 'Signed in with OAuth', 'evo-support' );
	__( 'Close', 'evo-support' );
	__( 'Give your agent the address and key', 'evo-support' );
	__( 'Done', 'evo-support' );
	__( 'Shown once', 'evo-support' );
	__( 'Put the address and the key in the settings of your agent now. To change them later, connect it again.', 'evo-support' );
	__( 'Key', 'evo-support' );
	_x( 'Signs in as you', 'An AI agent: the member signed in now', 'evo-support' );
	/* translators: %s: the first name of the team member an AI agent signs in as */
	_x( 'Signs in as %s', 'An AI agent: the member it signs in as', 'evo-support' );
	__( 'Name', 'evo-support' );
	/* translators: %s: the name an AI agent gives itself, as Claude Code */
	__( 'Shown in the inbox beside its replies, with the member it works for. Empty, it goes by %s, the name it gives itself.', 'evo-support' );
	__( 'Shown in the inbox beside its replies, with the member it works for. Empty, it goes by the name it gives itself when it connects, as Claude Code.', 'evo-support' );
	__( 'Agent renamed', 'evo-support' );
	/* translators: %s: the name of an AI agent, as Claude Code */
	_x( 'Rename %s', 'An AI agent', 'evo-support' );
	__( 'Cancel', 'evo-support' );
	__( 'Save', 'evo-support' );
	__( 'Create the key', 'evo-support' );
	__( 'Signs in as', 'evo-support' );
	__( 'It may do only what this member may do.', 'evo-support' );
	/* translators: %s: the name of the team member */
	_x( '%s (you)', 'A team member: the signed-in admin', 'evo-support' );
	__( 'It signs in as you, and may do only what you may do.', 'evo-support' );
	__( 'It may', 'evo-support' );
	__( 'Read chats', 'evo-support' );
	__( 'Write drafts', 'evo-support' );
	__( 'Its replies wait in the inbox for a member to read and send', 'evo-support' );
	__( 'Reply', 'evo-support' );
	__( 'Assign and close', 'evo-support' );
	__( 'Change the knowledge base', 'evo-support' );
	__( 'the help center and the Help tab', 'evo-support' );
	__( 'the Help tab', 'evo-support' );
	__( 'the help center', 'evo-support' );
	/* translators: 1: how many times, 2: when it was searched last, 3: where it was searched */
	_n( 'Searched %1$d time, last on %2$s, in %3$s', 'Searched %1$d times, last on %2$s, in %3$s', 1, 'evo-support' );
	/* translators: %d: how many visitors */
	_n( '%d visitor said something was missing, show what', '%d visitors said something was missing, show what', 1, 'evo-support' );
	/* translators: 1: the title of the draft, 2: what was searched for */
	_x( 'Draft “%1$s” started from the search for “%2$s”.', 'A notice: the draft, the search', 'evo-support' );
	__( 'Edit it', 'evo-support' );
	/* translators: %s: what was searched for */
	_x( '“%s” dismissed. It comes back if visitors search for it again.', 'A notice: the search', 'evo-support' );
	__( 'Undo', 'evo-support' );
	__( 'Dismiss this notice', 'evo-support' );
	__( 'Your help center starts here', 'evo-support' );
	/* translators: %s: the address of the help center */
	_x( 'Visitors see the help center at %s and the Help tab in the chat once an article is public. Until then the assistant answers from your pages and products.', 'The help center address', 'evo-support' );
	__( 'Write the first article', 'evo-support' );
	__( 'Searched, nothing found', 'evo-support' );
	__( 'Searches in the help center and the Help tab in the last 30 days that found no article', 'evo-support' );
	/* translators: %s: what was searched for */
	_x( '“%s”', 'A search, in quotes', 'evo-support' );
	__( 'Write an article', 'evo-support' );
	__( 'Dismiss', 'evo-support' );
	__( 'What was missing', 'evo-support' );
	/* translators: 1: the title of an article, 2: how many said yes, 3: how many said no */
	_x( '%1$s · %2$s yes, %3$s no', 'The drawer: an article, its answers', 'evo-support' );
	__( 'Nothing waiting. New answers show here and beside the article in the editor.', 'evo-support' );
	/* translators: 1: when, 2: where */
	_x( '%1$s · %2$s', 'A missing answer: when, where', 'evo-support' );
	__( 'Open the article', 'evo-support' );
	__( 'Visitors write these after No on Was this helpful. Done takes one off the list, for everyone on the team.', 'evo-support' );
	__( 'Choose files or drop them here', 'evo-support' );
	__( 'Send', 'evo-support' );
	__( 'Other ways to reach us: the chat, the support address, the help center and office hours, those the site has.', 'evo-support' );
	__( 'Evo Support form', 'evo-support' );
	__( 'A form of Settings, Forms: each sending opens a ticket or a chat.', 'evo-support' );
	__( 'Pick a form', 'evo-support' );
	__( 'Form', 'evo-support' );
	__( 'Other ways to reach us', 'evo-support' );
	__( 'Beside the form: the chat, the support address, the help center and office hours.', 'evo-support' );
	__( 'Edit the forms in Evo Support, Settings, Forms', 'evo-support' );
	/* translators: %s: the name of a form */
	__( 'Evo Support form %s, as visitors see it before they write', 'evo-support' );
	__( 'Pick the form this page shows. Each sending opens a ticket or a chat.', 'evo-support' );
	__( 'Make a form in Evo Support, Settings, Forms first.', 'evo-support' );
	_x( 'Evo Support', 'The plugin name', 'evo-support' );
	/* translators: %s: a day */
	_x( 'Read by the assistant on %s, after the last save. It reads each new version as you save.', 'The editor, a day', 'evo-support' );
	__( 'Not saved yet. The assistant answers from the last saved version.', 'evo-support' );
	__( 'The assistant is reading the new version…', 'evo-support' );
	__( 'The assistant read the new version, just now. Its answers use it from the next message.', 'evo-support' );
	__( 'Not published yet. The assistant reads it once it is published.', 'evo-support' );
	__( 'Not read yet. The assistant reads it each time you save.', 'evo-support' );
	__( 'Not published yet', 'evo-support' );
	__( 'Visitors do not see it', 'evo-support' );
	/* translators: 1: how many said yes, 2: how many said no */
	_x( '%1$s yes, %2$s no', 'How many found an article helpful', 'evo-support' );
	/* translators: 1: names, 2: the last name of the list */
	_x( '%1$s and %2$s', 'Two names', 'evo-support' );
	/* translators: 1: how many times, 2: the name of a website */
	_x( '%1$d on %2$s', 'The quotes of an article on a website', 'evo-support' );
	/* translators: 1: how many times, 2: each website with its count */
	_n( 'Quoted %1$d time in 30 days: %2$s', 'Quoted %1$d times in 30 days: %2$s', 1, 'evo-support' );
	/* translators: %d: how many times */
	_n( 'Quoted %d time in 30 days', 'Quoted %d times in 30 days', 1, 'evo-support' );
	__( 'Knowledge bases', 'evo-support' );
	__( 'No department uses it yet', 'evo-support' );
	/* translators: 1: the names of departments, 2: the names of websites */
	_x( 'Answers in %1$s, on %2$s', 'A knowledge base: the departments that use it, the websites that offer them', 'evo-support' );
	/* translators: %s: the names of departments */
	_x( 'Answers in %s', 'A knowledge base: the departments that use it', 'evo-support' );
	__( 'In no knowledge base, no help center lists it and no website answers from it. Save it like this to keep a draft for later.', 'evo-support' );
	/* translators: 1: the names of knowledge bases, 2: the names of departments, 3: the names of websites */
	_x( 'Listed in the help centers of %1$s. The assistants of %2$s answer from it on %3$s.', 'An article: knowledge bases, departments, websites', 'evo-support' );
	/* translators: 1: the names of knowledge bases, 2: the names of departments */
	_x( 'Listed in the help centers of %1$s. The assistants of %2$s answer from it.', 'An article: knowledge bases, departments', 'evo-support' );
	/* translators: %s: the names of knowledge bases */
	_x( 'Listed in the help centers of %s.', 'An article: knowledge bases', 'evo-support' );
	__( 'Public', 'evo-support' );
	__( 'In the help center, the Help tab and to the assistant', 'evo-support' );
	__( 'Only the assistant', 'evo-support' );
	__( 'Visitors never see it, the assistant answers from it', 'evo-support' );
	__( 'Shown to', 'evo-support' );
	__( 'Private, as its knowledge bases are. Only the assistants and the team read it. Put it in a public one for visitors to see it', 'evo-support' );
	__( 'Never suggest it', 'evo-support' );
	__( 'Left out of Popular in the help center and the Help tab. Search and the assistant still find it', 'evo-support' );
	__( 'On saving, it leaves the help center and the Help tab, and its address stops working. The assistant still answers from it.', 'evo-support' );
	__( 'Helpful', 'evo-support' );
	__( 'In chats', 'evo-support' );
	/* translators: %d: how many answers */
	_x( 'What visitors said was missing (%d)', 'The editor panel, how many answers wait', 'evo-support' );
	__( 'Nothing waiting. Visitors write these after No on Was this helpful.', 'evo-support' );
	/* translators: %s: what a visitor wrote */
	_x( '“%s”', 'What a visitor wrote, in quotes', 'evo-support' );
	__( 'Link', 'evo-support' );
	__( 'None, only the assistant reads it', 'evo-support' );
	__( 'Shown beside the article in the help center and in search results.', 'evo-support' );
	__( 'The help center lists the H2 headings of a long article at its top.', 'evo-support' );
	__( 'The assistant reads it too.', 'evo-support' );
	__( 'Categories are shared. A help center shows those that hold its articles.', 'evo-support' );
	/* translators: %s: the names of websites */
	_x( 'Article updated. The assistant reads the new version on %s.', 'The websites of an article', 'evo-support' );
	__( 'Article updated.', 'evo-support' );
	__( 'The answer could not be marked done. Try again.', 'evo-support' );
	__( 'Your requests', 'evo-support' );
	__( 'What a visitor sent by email, by a form, or from a chat that became a request.', 'evo-support' );
	__( 'The requests of the person reading show here, or a way to ask for them by email.', 'evo-support' );
	__( 'Documentation', 'evo-support' );
	__( 'Join Community', 'evo-support' );
	__( 'Translate Evo Support', 'evo-support' );
	__( 'Visitors see you are here', 'evo-support' );
	__( 'Visitors see the team is away and leave an email', 'evo-support' );
	__( 'Online', 'evo-support' );
	__( 'Away', 'evo-support' );
	__( 'Reconnecting', 'evo-support' );
	_x( 'Live', 'Messages arrive at once', 'evo-support' );
	/* translators: %s: the address of this site */
	_x( 'Domain: %s', 'The status of the connection, the site address', 'evo-support' );
	__( 'How messages travel', 'evo-support' );
	/* translators: %s: a time */
	_x( 'The connection to WordPlus Cloud dropped at %s. Messages still arrive every few seconds meanwhile, and it connects again by itself.', 'The status of the connection, a time', 'evo-support' );
	__( 'All good. WordPlus Cloud knows this site, so messages, typing and calls arrive at once.', 'evo-support' );
	__( 'The check could not run. Try again in a few minutes.', 'evo-support' );
	__( 'This check is not available on this site. Open WordPlus Cloud to see the connection.', 'evo-support' );
	__( 'Re-check', 'evo-support' );
	__( 'Open WordPlus Cloud', 'evo-support' );
	__( 'See WordPlus Cloud', 'evo-support' );
	/* translators: %s: the first name of a team member */
	_x( 'Only %s', 'Who may reply as an identity: one member', 'evo-support' );
	__( 'Everyone on the team', 'evo-support' );
	__( 'Nobody yet', 'evo-support' );
	/* translators: %s: the names of websites and departments */
	_x( 'The default on %s', 'An identity: where replies go as it unless the member picks another', 'evo-support' );
	__( 'Picked in the reply box, the default nowhere', 'evo-support' );
	_x( 'Own', 'An identity a member made for themselves', 'evo-support' );
	/* translators: %s: the name of an identity */
	_x( '%s is saved', 'An identity', 'evo-support' );
	/* translators: %s: the name of an identity */
	_x( '%s added. Pick it in the reply box, or make it the default where it answers.', 'An identity', 'evo-support' );
	__( 'Change the name', 'evo-support' );
	__( 'Add a name of your own', 'evo-support' );
	__( 'Add an identity', 'evo-support' );
	__( 'Add', 'evo-support' );
	__( 'What visitors read over your replies where you reply as it.', 'evo-support' );
	__( 'What visitors read over the replies of everyone who replies as it, as Support.', 'evo-support' );
	__( 'Title', 'evo-support' );
	__( 'A few words under the name. Leave it empty for none.', 'evo-support' );
	__( 'Customer care', 'evo-support' );
	__( 'Photo', 'evo-support' );
	__( 'A square picture, at least 96 by 96 pixels. Without one, its initial.', 'evo-support' );
	__( 'Its initial. Uploading a photo needs the right to upload files on this site.', 'evo-support' );
	__( 'Choose a photo', 'evo-support' );
	__( 'Choose another photo', 'evo-support' );
	__( 'Use its initial', 'evo-support' );
	__( 'A photo of the identity', 'evo-support' );
	__( 'Who replies as it', 'evo-support' );
	__( 'Chosen members and departments', 'evo-support' );
	__( 'Members', 'evo-support' );
	__( 'Departments', 'evo-support' );
	__( 'The default on', 'evo-support' );
	__( 'Where your replies go as it unless you pick another in the reply box. A department of the team naming its own identity comes first.', 'evo-support' );
	__( 'Where replies go as it unless the member picks another in the reply box. A department comes before its website, and a member of their own before the team.', 'evo-support' );
	__( 'Websites', 'evo-support' );
	/* translators: 1: the name of an AI agent, 2: how long ago, such as 5 minutes ago */
	_x( '%1$s drafted this reply %2$s', 'An AI agent left a draft of the reply: the agent, how long ago', 'evo-support' );
	/* translators: %s: the name of an AI agent */
	_x( 'Drafted by %s', 'The words of the reply came from a draft of an AI agent', 'evo-support' );
	__( 'Draft by an AI agent', 'evo-support' );
	__( 'Use it', 'evo-support' );
	__( 'Add below your words', 'evo-support' );
	__( 'Discard', 'evo-support' );
	__( 'Improve it', 'evo-support' );
	__( 'Fix spelling and grammar', 'evo-support' );
	__( 'Make it shorter', 'evo-support' );
	__( 'Make it friendlier', 'evo-support' );
	__( 'Make it more formal', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'In the language of %s', 'Rewrite the reply in the language the visitor writes in', 'evo-support' );
	__( 'Rewrite it', 'evo-support' );
	/* translators: 1: the name of the assistant, 2: what it read */
	_x( 'A draft by %1$s from %2$s', 'A reply drafted by AI: the assistant, what it read', 'evo-support' );
	/* translators: %s: the name of the assistant */
	_x( 'A draft by %s', 'A reply drafted by AI: the assistant', 'evo-support' );
	__( 'improved', 'evo-support' );
	__( 'spelling and grammar fixed', 'evo-support' );
	__( 'shorter', 'evo-support' );
	__( 'friendlier', 'evo-support' );
	__( 'more formal', 'evo-support' );
	__( 'in the language of the visitor', 'evo-support' );
	__( 'as you asked', 'evo-support' );
	/* translators: 1: how it changed the reply, such as shortened, 2: the name of the assistant, 3: what it read */
	_x( 'Your reply %1$s by %2$s, checked against %3$s', 'A reply rewritten by AI: how, the assistant, what it read', 'evo-support' );
	/* translators: 1: how it changed the reply, such as shortened, 2: the name of the assistant */
	_x( 'Your reply %1$s by %2$s', 'A reply rewritten by AI: how, the assistant', 'evo-support' );
	__( 'Write with AI', 'evo-support' );
	__( 'Nothing is sent until you send it.', 'evo-support' );
	__( 'Improve your reply', 'evo-support' );
	__( 'Or say how to change it', 'evo-support' );
	__( 'Or say how to change it, such as: mention the free returns', 'evo-support' );
	__( 'Or draft a new reply', 'evo-support' );
	__( 'Draft a reply', 'evo-support' );
	__( 'What should it say? Leave it empty to answer from the conversation.', 'evo-support' );
	__( 'Such as: say sorry for the delay, offer the prepaid label, keep it short', 'evo-support' );
	__( 'Tone', 'evo-support' );
	__( 'As the assistant writes', 'evo-support' );
	__( 'Friendly', 'evo-support' );
	__( 'Neutral', 'evo-support' );
	__( 'Formal', 'evo-support' );
	__( 'Length', 'evo-support' );
	__( 'As the conversation needs', 'evo-support' );
	__( 'Short', 'evo-support' );
	__( 'A paragraph or two', 'evo-support' );
	__( 'Detailed', 'evo-support' );
	__( 'Writing the draft', 'evo-support' );
	__( 'Write the draft', 'evo-support' );
	__( 'Suggested by AI', 'evo-support' );
	__( 'Try again', 'evo-support' );
	__( 'No push from this site', 'evo-support' );
	__( 'Push and ringing calls are not on for this site. They come with WordPlus Cloud.', 'evo-support' );
	__( 'Push stopped on this site', 'evo-support' );
	__( 'The administrator of the site can tell you more.', 'evo-support' );
	__( 'Push is off in the settings of this site. The administrator of the site can tell you more.', 'evo-support' );
	_x( 'today', 'When a visitor was blocked', 'evo-support' );
	__( 'their account, on every device they sign in on', 'evo-support' );
	__( 'their account', 'evo-support' );
	__( 'this browser', 'evo-support' );
	/* translators: 1: an IP address, 2: the day the block ends */
	_x( '%1$s until %2$s', 'A blocked address and the day it ends', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'You blocked %s today', 'A visitor', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: a day */
	_x( 'You blocked %1$s on %2$s', 'A visitor, a day', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor */
	_x( '%1$s blocked %2$s today', 'A team member, a visitor', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor, 3: a day */
	_x( '%1$s blocked %2$s on %3$s', 'A team member, a visitor, a day', 'evo-support' );
	/* translators: %s: a day */
	_x( 'Blocked by you, %s.', 'A day', 'evo-support' );
	/* translators: 1: the name of a team member, 2: a day */
	_x( 'Blocked by %1$s, %2$s.', 'A team member, a day', 'evo-support' );
	__( 'New messages and calls of this visitor are held.', 'evo-support' );
	__( 'Their new messages and calls are held and do not reach the team. They are not told.', 'evo-support' );
	__( 'Unblock', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s is unblocked. New messages reach the team again', 'A visitor', 'evo-support' );
	__( 'Restore', 'evo-support' );
	__( 'This visitor', 'evo-support' );
	__( 'Blocked', 'evo-support' );
	/* translators: %s: a day */
	_x( 'by you, %s', 'A day', 'evo-support' );
	/* translators: 1: the name of a team member, 2: a day */
	_x( 'by %1$s, %2$s', 'A team member, a day', 'evo-support' );
	/* translators: %s: why the visitor was blocked */
	_x( 'Reason: %s', 'Why a visitor was blocked', 'evo-support' );
	__( 'No reason given', 'evo-support' );
	/* translators: %s: what the block holds, such as their email and their address */
	_x( 'Holds %s', 'What a block holds a visitor by', 'evo-support' );
	_x( 'Not spam', 'A chat or ticket marked as spam', 'evo-support' );
	__( 'It moves to Spam, and new emails from its sender go there too.', 'evo-support' );
	__( 'Mark as spam', 'evo-support' );
	__( 'Their messages and calls stop reaching the team. They are not told.', 'evo-support' );
	__( 'Block this sender', 'evo-support' );
	__( 'Block this visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s is blocked', 'A visitor', 'evo-support' );
	/* translators: %s: the email address of the visitor */
	_x( 'The email they gave, %s', 'A visitor email', 'evo-support' );
	__( 'A new chat that gives it is held too.', 'evo-support' );
	/* translators: %s: an IP address */
	_x( 'Their address, %s, for 7 days', 'An IP address', 'evo-support' );
	__( 'Others on the same network would be held too.', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Block %s?', 'A visitor', 'evo-support' );
	__( 'Block the visitor', 'evo-support' );
	__( 'Their messages and calls stop reaching the team. They are not told: to them the chat looks as when the team is away. This chat closes.', 'evo-support' );
	__( 'Why, for the team (optional)', 'evo-support' );
	__( 'Insults and threats', 'evo-support' );
	__( 'Shown beside the visitor and in Settings, never to the visitor.', 'evo-support' );
	__( 'Also hold', 'evo-support' );
	__( 'Close without blocking', 'evo-support' );
	_x( 'Block', 'Block a visitor', 'evo-support' );
	__( 'Their messages and calls stop reaching the team. They are not told. This chat closes.', 'evo-support' );
	/* translators: %s: the email address of the visitor */
	_x( 'Also hold %s', 'A visitor email', 'evo-support' );
	__( 'A new chat that gives this email is held too.', 'evo-support' );
	_x( 'a tab', 'What a visitor shares', 'evo-support' );
	_x( 'a window', 'What a visitor shares', 'evo-support' );
	_x( 'their screen', 'What a visitor shares', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'You see only the tab %s chose. Nothing is recorded.', 'Under a shared screen, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'You see only the window %s chose. Nothing is recorded.', 'Under a shared screen, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'You see only the screen %s chose. Nothing is recorded.', 'Under a shared screen, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Calling %s…', 'The call bar, the visitor', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: how long the call took, such as 4:05 */
	_x( 'Video call with %1$s · %2$s', 'The call bar: the visitor, its length', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: how long the call took, such as 4:05 */
	_x( 'Voice call with %1$s · %2$s', 'The call bar: the visitor, its length', 'evo-support' );
	/* translators: %s: what the visitor shares, such as a tab or a window */
	_x( 'In a video call, sharing %s', 'The visitor, what they share', 'evo-support' );
	/* translators: %s: what the visitor shares, such as a tab or a window */
	_x( 'In a voice call, sharing %s', 'The visitor, what they share', 'evo-support' );
	/* translators: %s: where the visitor is, such as On the site */
	_x( 'In a video call with you · %s', 'The visitor, where they are', 'evo-support' );
	/* translators: %s: where the visitor is, such as On the site */
	_x( 'In a voice call with you · %s', 'The visitor, where they are', 'evo-support' );
	__( 'Video call, on now', 'evo-support' );
	__( 'Voice call, on now', 'evo-support' );
	/* translators: %s: the address of the page the visitor is on */
	_x( 'to share their screen, from %s.', 'A visitor calling, the page they are on', 'evo-support' );
	_x( 'to share their screen.', 'A visitor calling', 'evo-support' );
	/* translators: %s: the address of the page the visitor is on */
	_x( 'video, from %s.', 'A visitor calling, the page they are on', 'evo-support' );
	/* translators: %s: the address of the page the visitor is on */
	_x( 'voice, from %s.', 'A visitor calling, the page they are on', 'evo-support' );
	_x( 'video.', 'A visitor calling', 'evo-support' );
	_x( 'voice.', 'A visitor calling', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s is calling', 'A visitor calling', 'evo-support' );
	__( 'It rings in every tab where the team has the inbox open.', 'evo-support' );
	__( 'It rings in every tab where you have the inbox open.', 'evo-support' );
	__( 'Decline', 'evo-support' );
	__( 'Answer', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Call with %s', 'The call, the visitor', 'evo-support' );
	__( 'End call', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: what they share, such as a tab or a window */
	_x( '%1$s is sharing %2$s', 'The visitor, what they share', 'evo-support' );
	__( 'Stop viewing', 'evo-support' );
	__( 'See their screen', 'evo-support' );
	/* translators: %1$s and %2$s: the name of the visitor */
	_x( 'Asked to see the screen of %1$s, waiting for %2$s', 'The visitor, twice', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s picks a tab, a window or the whole screen, and can stop at any time.', 'The visitor', 'evo-support' );
	__( 'The conversation could not be deleted.', 'evo-support' );
	__( 'The conversation could not be restored.', 'evo-support' );
	__( 'The conversation could not be marked as spam.', 'evo-support' );
	__( 'The conversation could not be taken out of Spam.', 'evo-support' );
	__( 'Good', 'evo-support' );
	__( 'Not good', 'evo-support' );
	_x( 'Direct', 'Where a visitor came from', 'evo-support' );
	_x( 'Email', 'Where a visitor came from', 'evo-support' );
	_x( 'Now', 'A time in the list of chats', 'evo-support' );
	/* translators: %d: how many minutes */
	_x( '%d min', 'A time in the list of chats, minutes ago', 'evo-support' );
	_x( 'Yesterday', 'A time in the list of chats', 'evo-support' );
	__( 'User agent copied', 'evo-support' );
	__( 'Copy the user agent', 'evo-support' );
	/* translators: %s: what was typed as an email address */
	__( '%s does not look like an email address. Check it and send again.', 'evo-support' );
	/* translators: %d: how many addresses at most */
	__( 'Cc and Bcc each take %d addresses at most.', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'Remove %s', 'An address in Cc or Bcc', 'evo-support' );
	__( 'Add an address', 'evo-support' );
	/* translators: %d: the number of a ticket */
	_x( 'Delete ticket %d for good?', 'A ticket number', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Delete the chat with %s for good?', 'A visitor', 'evo-support' );
	__( 'Its messages, files and emails are deleted for good. This cannot be undone. The person is not told, and a new email from them comes in as new.', 'evo-support' );
	__( 'Delete for good', 'evo-support' );
	/* translators: %d: the number of a ticket */
	_x( 'Ticket %d is deleted.', 'A toast, the number', 'evo-support' );
	__( 'The chat is deleted.', 'evo-support' );
	/* translators: %d: the number of a ticket */
	_x( 'Ticket %d is in Deleted now.', 'A toast, the number', 'evo-support' );
	__( 'The chat is in Deleted now.', 'evo-support' );
	/* translators: %d: the number of a ticket */
	_x( 'Ticket %d is restored.', 'A toast, the number', 'evo-support' );
	__( 'The chat is restored.', 'evo-support' );
	__( 'Delete this ticket', 'evo-support' );
	__( 'Delete this chat', 'evo-support' );
	__( 'Hide the quoted text', 'evo-support' );
	__( 'Show the quoted text', 'evo-support' );
	__( 'The email as it was written', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: how many minutes */
	_n( '%1$s waited %2$d minute. Nobody had taken it', '%1$s waited %2$d minutes. Nobody had taken it', 1, 'evo-support' );
	/* translators: %s: the name of the assistant */
	_x( '%s answered at once. Nobody had taken it', 'Over a fast reply by AI, the assistant', 'evo-support' );
	/* translators: %s: how many cents */
	_n( '%s cent', '%s cents', 1, 'evo-support' );
	__( 'The AI line at the top, as set', 'evo-support' );
	__( 'The AI line at the bottom, as set', 'evo-support' );
	__( 'No AI line', 'evo-support' );
	__( 'In place of the copy of the form', 'evo-support' );
	__( 'In place of We got your email', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Open for the team. Solved when %s presses This answered my question', 'Under a fast reply by AI, the person', 'evo-support' );
	__( 'you', 'evo-support' );
	__( 'the team', 'evo-support' );
	/* translators: 1: the name of who flagged it, 2: why */
	_x( 'Flagged by %1$s: %2$s', 'A fast reply by AI the team flagged: who, why', 'evo-support' );
	/* translators: %s: the name of who flagged it */
	_x( 'Flagged by %s', 'A fast reply by AI the team flagged, who', 'evo-support' );
	/* translators: %s: the name of who approved it */
	_x( 'Approved by %s', 'A fast reply by AI the team approved, who', 'evo-support' );
	_x( 'Approve', 'A fast reply by AI', 'evo-support' );
	_x( 'Flag', 'A fast reply by AI', 'evo-support' );
	__( 'Flag this fast reply', 'evo-support' );
	__( 'What was wrong with it', 'evo-support' );
	__( 'A short note for whoever sets up the assistant. The ticket stays as it is.', 'evo-support' );
	__( 'Fast reply sent by AI', 'evo-support' );
	_x( 'AI', 'The badge beside the assistant', 'evo-support' );
	__( 'By email', 'evo-support' );
	_x( 'Unanswered', 'A folder of the inbox: what needs an answer of the team, whoever has it', 'evo-support' );
	_x( 'Live now', 'A folder of the inbox: the chats whose visitor is on the site', 'evo-support' );
	_x( 'Unassigned', 'A folder of the inbox: what nobody has', 'evo-support' );
	_x( 'Mine', 'A folder of the inbox: what the member has', 'evo-support' );
	_x( 'Assigned', 'A folder of the inbox: what someone else has', 'evo-support' );
	_x( 'Closed', 'A folder of the inbox: closed chats and solved tickets', 'evo-support' );
	_x( 'To approve', 'A folder of the inbox: requests of the assistant', 'evo-support' );
	_x( 'Answered by AI', 'A folder of the inbox: tickets with a fast reply by AI', 'evo-support' );
	_x( 'Starred', 'A folder of the inbox: what the member starred', 'evo-support' );
	_x( 'Drafts', 'A folder of the inbox: the replies the member began and did not send', 'evo-support' );
	_x( 'Pending', 'A folder of the inbox: what waits on its customer, or is snoozed', 'evo-support' );
	_x( 'Deleted', 'A folder of the inbox: the chats and tickets deleted, until restored or deleted for good', 'evo-support' );
	_x( 'Open', 'Chats not closed', 'evo-support' );
	_x( 'Who has it', 'A heading of the folders of the inbox: Unassigned, Mine, Assigned', 'evo-support' );
	_x( 'Status', 'A heading of the folders of the inbox: Pending, Closed, Spam, Deleted', 'evo-support' );
	_x( 'Spam', 'A folder of the inbox: the emails held as spam', 'evo-support' );
	_x( 'Visitors', 'A folder of the inbox: who is on the site', 'evo-support' );
	_x( 'On the site', 'A heading of the folders of the inbox: Visitors', 'evo-support' );
	__( 'New ticket', 'evo-support' );
	__( 'Folders', 'evo-support' );
	/* translators: 1: the name of a folder, 2: how many */
	_x( '%1$s, %2$d', 'A folder and its number', 'evo-support' );
	/* translators: %s: how long, such as 5 min */
	_x( 'Live · %s', 'A live chat and how long its visitor has waited', 'evo-support' );
	_x( 'Live', 'A chat whose visitor is on the site', 'evo-support' );
	/* translators: %s: when it comes back, such as tomorrow 9:00 */
	_x( 'Until %s', 'A snoozed ticket, when it comes back', 'evo-support' );
	/* translators: %s: how long, such as 5 min */
	_x( 'On them · %s', 'A row that waits on its visitor, how long', 'evo-support' );
	/* translators: %s: a time */
	_x( 'Answer by %s', 'A time today', 'evo-support' );
	/* translators: %s: the time left before a reply goes, such as 0:42 */
	_x( 'Sending · %s', 'A row: a reply waiting for its Undo, the time left', 'evo-support' );
	__( 'Sending…', 'evo-support' );
	/* translators: %d: how many seconds */
	_n( 'Sending in %d second', 'Sending in %d seconds', 1, 'evo-support' );
	_x( 'You:', 'Before the last message of a chat, the member looking wrote it', 'evo-support' );
	/* translators: %s: the title or the address of a page */
	_x( 'On %s', 'The page a visitor is on', 'evo-support' );
	__( 'No message yet', 'evo-support' );
	/* translators: %d: the number of a ticket */
	_x( '#%d', 'A ticket number', 'evo-support' );
	_x( 'Chat', 'A row of the inbox that is a chat', 'evo-support' );
	__( 'Test', 'evo-support' );
	_x( 'Urgent', 'A priority', 'evo-support' );
	_x( 'High', 'A priority', 'evo-support' );
	_x( 'Nobody', 'Nobody has the chat', 'evo-support' );
	/* translators: %s: the words searched for */
	_x( 'Search: %s', 'The words searched in every folder', 'evo-support' );
	_x( 'Answered by an assistant', 'The chats an assistant answered, in every folder', 'evo-support' );
	/* translators: 1: how many to answer, such as 3 to answer, 2: how many wait, such as 2 waiting on them */
	_x( '%1$s · %2$s', 'A folder: how many to answer, how many waiting', 'evo-support' );
	/* translators: %d: how many */
	_n( '%d to answer', '%d to answer', 1, 'evo-support' );
	/* translators: %d: how many */
	_n( '%d waiting on them', '%d waiting on them', 1, 'evo-support' );
	__( 'Sort by', 'evo-support' );
	__( 'The chats an assistant answered', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( 'The chats %s answered', 'An assistant', 'evo-support' );
	__( 'Show every chat', 'evo-support' );
	__( 'Number', 'evo-support' );
	__( 'Conversation', 'evo-support' );
	__( 'Assigned to', 'evo-support' );
	__( 'Closed', 'evo-support' );
	__( 'Waiting since', 'evo-support' );
	__( 'The inbox did not load.', 'evo-support' );
	__( 'Nothing here yet', 'evo-support' );
	__( 'Visitors start a chat from the bubble on your site, and emails and forms open tickets. Each arrives here with a sound, while the inbox is open.', 'evo-support' );
	__( 'Try it as a visitor', 'evo-support' );
	__( 'More', 'evo-support' );
	__( 'Loading the visitors', 'evo-support' );
	__( 'Nobody is on the site right now. Who comes shows here as they come.', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s sees your pointer. Click a part of their page to point at it.', 'The note over the page, the visitor', 'evo-support' );
	__( 'Your clicks and typing act on their page.', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s took control back.', 'The note over the page, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s touched the page, so the control is theirs again.', 'The note over the page, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s is touching the page. Their finger shows as a dot.', 'The note over the page, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'You gave the control back. %s sees your pointer again.', 'The note over the page, the visitor', 'evo-support' );
	__( 'Click a part of their page to point at it.', 'evo-support' );
	__( 'Type a label, then click a part of their page to ring it.', 'evo-support' );
	__( 'The highlight is gone from their page.', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Paying and placing the order stay with %s.', 'The note over the page, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Only %s can send this form.', 'The note over the page, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'This link leaves the site, so only %s can open it.', 'The note over the page, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s sees each letter as you type.', 'The note over the page, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s sees your click.', 'The note over the page, the visitor', 'evo-support' );
	_x( 'Here', 'The label of a ring with no label typed', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s sees the ring and your label on their page.', 'The note over the page, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s sees your pointer there.', 'The note over the page, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s sees your choice.', 'The note over the page, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Card fields are hidden from you, and only %s can fill them.', 'The note over the page, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Card fields are hidden from you. Only %s sees and fills them.', 'The note over the page, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Password fields are hidden from you, and only %s can fill them.', 'The note over the page, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Password fields are hidden from you. Only %s sees and fills them.', 'The note over the page, the visitor', 'evo-support' );
	__( 'This part of the page is hidden from you.', 'evo-support' );
	/* translators: %s: the name of a field of the page */
	_x( '%s, hidden from you', 'A hidden field of the page, its name', 'evo-support' );
	_x( 'Hidden', 'A part of the page hidden from the team', 'evo-support' );
	__( 'See their page', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Asked to see the page, waiting for %s', 'The visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s answers in the chat. You would see only the pages of this site they are on, never other tabs or apps.', 'The visitor', 'evo-support' );
	__( 'Stop', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'You are controlling the page for %s', 'The visitor', 'evo-support' );
	__( 'Give back', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'The page %s is on', 'The visitor', 'evo-support' );
	__( 'You control their page', 'evo-support' );
	__( 'You see their page', 'evo-support' );
	/* translators: %s: where the visitor is, such as On the site */
	_x( 'Online · %s, on their phone', 'A visitor online: where they are, their device', 'evo-support' );
	/* translators: %s: where the visitor is, such as On the site */
	_x( 'Online · %s, on their tablet', 'A visitor online: where they are, their device', 'evo-support' );
	/* translators: %s: where the visitor is, such as On the site */
	_x( 'Online · %s, on their computer', 'A visitor online: where they are, their device', 'evo-support' );
	/* translators: %d: how many minutes */
	_x( 'You see it now, controlled it for %d min', 'The page of the visitor, minutes', 'evo-support' );
	__( 'You see it now', 'evo-support' );
	/* translators: 1: how many minutes, 2: how many minutes */
	_x( 'You saw it for %1$d min, controlled it for %2$d min', 'The page of the visitor, minutes twice', 'evo-support' );
	/* translators: %d: how many minutes */
	_x( 'You saw it for %d min', 'The page of the visitor, minutes', 'evo-support' );
	__( 'Not seen yet', 'evo-support' );
	__( 'Their page', 'evo-support' );
	__( 'Chats, folded while you see a page', 'evo-support' );
	__( 'Chats', 'evo-support' );
	_x( 'just now', 'How long the page was seen', 'evo-support' );
	/* translators: %d: how many minutes */
	_x( '%d min', 'How long the page was seen, minutes', 'evo-support' );
	/* translators: %s: the title of the page */
	_x( '%s, live from their phone', 'The page view, the page title', 'evo-support' );
	/* translators: %s: the title of the page */
	_x( '%s, live from their computer', 'The page view, the page title', 'evo-support' );
	__( 'Your clicks and typing act on their page', 'evo-support' );
	__( 'Click a part of their page to ring it', 'evo-support' );
	__( 'Click a part of their page to point at it', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'The page %s is on, live', 'The visitor', 'evo-support' );
	__( 'Point', 'evo-support' );
	__( 'Highlight', 'evo-support' );
	__( 'Label', 'evo-support' );
	__( 'Clear the highlight', 'evo-support' );
	__( 'Ask to control', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Asked to control, waiting for %s', 'The visitor', 'evo-support' );
	__( 'Your clicks and typing act on their phone. A touch of theirs takes it back.', 'evo-support' );
	__( 'Your clicks and typing act on their computer. A click of theirs takes it back.', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s is opening another page of the site…', 'The note over the page, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Waiting for the page of %s…', 'The note over the page, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s sees your pointer.', 'The note over the page, the visitor', 'evo-support' );
	__( 'You see only this page of the site. Password and card fields are hidden. Nothing is recorded.', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'The page of %s, as they see it', 'The visitor', 'evo-support' );
	/* translators: %s: the name of a field of the page */
	_x( '%s, typed into their page', 'A field of the page of the visitor', 'evo-support' );
	__( 'A field, typed into their page', 'evo-support' );
	__( 'A list, picked on their page', 'evo-support' );
	__( 'Nobody', 'evo-support' );
	/* translators: %s: the first name of the team member */
	_x( '%s (you)', 'A team member, the one looking', 'evo-support' );
	__( 'Assign to', 'evo-support' );
	/* translators: %s: who has the chat, such as you or a first name */
	_x( 'Assigned to %s. Change who has it', 'Who has a chat', 'evo-support' );
	__( 'More for this ticket', 'evo-support' );
	__( 'More for this chat', 'evo-support' );
	/* translators: %d: how many emails, chats and tickets */
	_n( '%d in Spam', '%d in Spam', 1, 'evo-support' );
	/* translators: %d: how many emails */
	_n( '%d email held as spam', '%d emails held as spam', 1, 'evo-support' );
	_x( 'Review', 'The emails held as spam', 'evo-support' );
	/* translators: %d: the number of a ticket */
	_x( 'Ticket %d opened from it. Its sender is no longer held.', 'A toast, the number', 'evo-support' );
	/* translators: %s: an email address */
	_x( '%s is a trusted form now. The people it sends for get the automatic replies when its email passes the sender check.', 'A toast, an address', 'evo-support' );
	_x( 'Deleted.', 'A held email', 'evo-support' );
	/* translators: %s: an email address or a domain */
	_x( 'Blocked %s. Its emails go straight to spam.', 'An address or a domain', 'evo-support' );
	__( 'Held as spam', 'evo-support' );
	/* translators: 1: the support address, 2: how many days */
	_nx( 'Emails to %1$s that your mail service or the checks of Settings, Email held back. Each is deleted after %2$d day.', 'Emails to %1$s that your mail service or the checks of Settings, Email held back. Each is deleted after %2$d days.', 1, 'The support address, the days', 'evo-support' );
	/* translators: %d: how many days */
	_n( 'Emails that your mail service or the checks of Settings, Email held back. Each is deleted after %d day.', 'Emails that your mail service or the checks of Settings, Email held back. Each is deleted after %d days.', 1, 'evo-support' );
	__( 'Back to the tickets', 'evo-support' );
	__( 'Loading the held emails', 'evo-support' );
	__( 'No subject', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'Sent for them by %s', 'A held email another address sent for its person', 'evo-support' );
	_x( 'Hide', 'A held email read whole', 'evo-support' );
	_x( 'Read', 'A held email, shown whole', 'evo-support' );
	__( 'Not spam, open a ticket', 'evo-support' );
	__( 'Trust this form', 'evo-support' );
	_x( 'Delete', 'A held email', 'evo-support' );
	/* translators: %s: an email address or a domain */
	_x( 'Block %s', 'An address or a domain', 'evo-support' );
	__( 'Nothing held. Blocked senders are listed in Settings, Email.', 'evo-support' );
	_x( 'Show more', 'Older emails held as spam', 'evo-support' );
	_x( 'Marked as spam by your team', 'Chats and tickets in the Spam folder', 'evo-support' );
	/* translators: %d: how many days */
	_n( 'New emails from their senders go to Spam too. Each is deleted after %d day.', 'New emails from their senders go to Spam too. Each is deleted after %d days.', 1, 'evo-support' );
	/* translators: 1: the number of a ticket, 2: its subject */
	_x( '#%1$d %2$s', 'A ticket: its number and subject', 'evo-support' );
	__( 'Chat', 'evo-support' );
	_x( 'A ticket your team marked as spam', 'In the Spam folder', 'evo-support' );
	_x( 'A chat your team marked as spam', 'In the Spam folder', 'evo-support' );
	_x( 'Open', 'A chat or ticket marked as spam', 'evo-support' );
	_x( 'Show more', 'Older chats and tickets marked as spam', 'evo-support' );
	_x( 'Held emails', 'The emails held as spam, under the chats and tickets marked as spam', 'evo-support' );
	/* translators: %s: the addresses an email was sent to */
	_x( 'To %s', 'A held email', 'evo-support' );
	/* translators: %s: the names of the files of an email */
	_x( 'Files %s', 'A held email', 'evo-support' );
	/* translators: %s: the name of a file */
	_x( 'Not kept %s', 'A held email, a file it brought', 'evo-support' );
	_x( 'A file with no name', 'A file an email brought', 'evo-support' );
	_x( 'Its words', 'A held email read whole', 'evo-support' );
	__( 'No words, only files.', 'evo-support' );
	__( 'About spam', 'evo-support' );
	__( 'Why an email is held', 'evo-support' );
	/* translators: %d: how many emails */
	_n( 'Your mail service marked it as spam. It failed the sender check of its own domain. Or one address sent more than %d new email in an hour.', 'Your mail service marked it as spam. It failed the sender check of its own domain. Or one address sent more than %d new emails in an hour.', 1, 'evo-support' );
	__( 'Newsletters, lists and automatic replies stay in your mailbox, unread, unless your mail service took them for spam. Then they wait here too.', 'evo-support' );
	__( 'Settings, Email', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: the name of a website */
	_x( '%1$s on %2$s', 'A notification: the visitor, the website of their chat', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'New chat: %s', 'A notification, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'New ticket: %s', 'A notification, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s answered your invitation', 'A notification, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s answered by email', 'A notification, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'New message from %s', 'A notification, the visitor', 'evo-support' );
	__( 'Connected again. Messages arrive at once.', 'evo-support' );
	/* translators: %d: how many replies */
	_n( 'The mailbox connected. %d reply by email came in.', 'The mailbox connected. %d replies by email came in.', 1, 'evo-support' );
	__( 'The mailbox connected.', 'evo-support' );
	__( 'The key works. The assistant answers new chats again.', 'evo-support' );
	_x( 'Inbox', 'Page title', 'evo-support' );
	__( 'Open the new chat', 'evo-support' );
	_x( 'now', 'A notification, when', 'evo-support' );
	__( 'Close the details', 'evo-support' );
	__( 'About the visitor', 'evo-support' );
	__( 'Install the inbox', 'evo-support' );
	__( 'Install the inbox as an app', 'evo-support' );
	__( 'A window of its own, the count of waiting chats on its icon, and its notifications, on this computer.', 'evo-support' );
	__( 'In Safari, choose File, then Add to Dock, for a window of its own with the count of waiting chats on its icon.', 'evo-support' );
	__( 'Install', 'evo-support' );
	__( 'Not now', 'evo-support' );
	__( 'The app for phones', 'evo-support' );
	/* translators: %s: the name of the app, WordPlus */
	_x( 'Get the %s app', 'The name of the app for phones', 'evo-support' );
	/* translators: %s: the address of the site */
	_x( 'A push when a chat needs you, and calls that ring with the phone locked. In the app, add %s.', 'The address of the site', 'evo-support' );
	/* translators: %s: the address of the site */
	_x( 'Every site you answer for, each with its own inbox. In the app, add %s.', 'The address of the site', 'evo-support' );
	_x( 'App Store', 'The store of the iPhone', 'evo-support' );
	_x( 'Google Play', 'The store of Android', 'evo-support' );
	_x( 'Ctrl', 'The key', 'evo-support' );
	__( 'Move', 'evo-support' );
	__( 'Next in the folder', 'evo-support' );
	__( 'Earlier in the folder', 'evo-support' );
	__( 'Search', 'evo-support' );
	__( 'Back to the folder, nothing changes', 'evo-support' );
	_x( 'Esc', 'The key', 'evo-support' );
	__( 'Act', 'evo-support' );
	__( 'Take it', 'evo-support' );
	__( 'Close the chat', 'evo-support' );
	__( 'Make it a ticket', 'evo-support' );
	__( 'Snooze a ticket', 'evo-support' );
	__( 'Write', 'evo-support' );
	__( 'Note', 'evo-support' );
	__( 'Saved replies, first in a reply', 'evo-support' );
	_x( 'Enter', 'The key', 'evo-support' );
	__( 'Send and close', 'evo-support' );
	__( 'Send a reply to a ticket', 'evo-support' );
	__( 'Keyboard keys', 'evo-support' );
	__( 'Single letters work while no field has the cursor.', 'evo-support' );
	__( 'Single letters are off for you. Enter still sends.', 'evo-support' );
	__( 'Turn them off in Your profile', 'evo-support' );
	__( 'Turn them on in Your profile', 'evo-support' );
	__( 'They can be turned off in Your profile.', 'evo-support' );
	_x( 'To answer first', 'How the inbox is sorted', 'evo-support' );
	_x( 'To answer first, newest first', 'How the inbox is sorted', 'evo-support' );
	_x( 'Latest activity', 'How the chats are sorted', 'evo-support' );
	_x( 'Latest activity first', 'How the chats are sorted', 'evo-support' );
	_x( 'Longest wait', 'How the chats are sorted', 'evo-support' );
	_x( 'Longest wait first', 'How the chats are sorted', 'evo-support' );
	__( 'Answer by', 'evo-support' );
	_x( 'Soonest to answer first', 'How the inbox is sorted', 'evo-support' );
	__( 'Priority', 'evo-support' );
	_x( 'Highest priority first', 'How the inbox is sorted', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( '%s, removed', 'A website removed since, in the inbox', 'evo-support' );
	/* translators: %s: what was searched for */
	_x( 'Nothing says %s', 'A search of the inbox that found nothing, what was searched', 'evo-support' );
	__( 'Searched names, emails, messages, ticket numbers and order numbers, open and closed.', 'evo-support' );
	__( 'Nothing open on this website', 'evo-support' );
	__( 'The other websites are under All websites.', 'evo-support' );
	__( 'Nothing open here', 'evo-support' );
	__( 'The other departments are under All departments.', 'evo-support' );
	__( 'Everything is answered', 'evo-support' );
	__( 'New chats and tickets arrive here with a sound, while the inbox is open.', 'evo-support' );
	__( 'See Pending', 'evo-support' );
	__( 'See Closed', 'evo-support' );
	__( 'Nothing is yours right now', 'evo-support' );
	/* translators: %d: how many */
	_n( '%d has nobody.', '%d have nobody.', 1, 'evo-support' );
	__( 'Chats and tickets you take or are given show here.', 'evo-support' );
	__( 'See Unassigned', 'evo-support' );
	__( 'Everything has someone', 'evo-support' );
	__( 'A new chat or ticket shows here until someone takes it.', 'evo-support' );
	__( 'See Mine', 'evo-support' );
	__( 'What waits on the team shows here, whoever has it.', 'evo-support' );
	__( 'Nobody is in a chat right now', 'evo-support' );
	__( 'A chat whose visitor is on the site shows here, with a sound as it starts.', 'evo-support' );
	__( 'Nothing is with the others', 'evo-support' );
	__( 'What another member of the team has shows here.', 'evo-support' );
	__( 'Nothing to approve', 'evo-support' );
	__( 'A request of an assistant that needs you shows here.', 'evo-support' );
	__( 'Nothing waits on anyone', 'evo-support' );
	__( 'Answered after the visitor left, and snoozed, it waits here until they write back or its day comes.', 'evo-support' );
	__( 'No ticket had a fast reply by AI yet.', 'evo-support' );
	__( 'An assistant may answer new emails and forms first, in Settings.', 'evo-support' );
	__( 'Nothing starred yet', 'evo-support' );
	__( 'Star a chat or a ticket beside its name or subject to keep it here. Your stars are yours alone.', 'evo-support' );
	__( 'No drafts', 'evo-support' );
	__( 'A reply or a note you or your AI agents began in an open chat or ticket shows here, on every device you sign in from.', 'evo-support' );
	__( 'Nothing deleted', 'evo-support' );
	__( 'A chat or a ticket you delete waits here, to restore or to delete for good. A new message from its person brings it back.', 'evo-support' );
	__( 'Nothing closed yet', 'evo-support' );
	__( 'A chat closed by the team, the visitor or itself, and a ticket solved, show here.', 'evo-support' );
	__( 'Website', 'evo-support' );
	__( 'All websites', 'evo-support' );
	__( 'Department', 'evo-support' );
	__( 'All departments', 'evo-support' );
	__( 'My departments', 'evo-support' );
	/* translators: %s: the name of a tool */
	_x( 'You approved %s', 'A request of the assistant, decided by the member looking: its tool', 'evo-support' );
	/* translators: %s: the name of who approved */
	_x( 'Approved by %s', 'A request of the assistant: who approved it', 'evo-support' );
	__( 'Approved', 'evo-support' );
	/* translators: %s: the name of a tool */
	_x( 'You declined %s', 'A request of the assistant, decided by the member looking: its tool', 'evo-support' );
	/* translators: %s: the name of who declined */
	_x( 'Declined by %s', 'A request of the assistant: who declined it', 'evo-support' );
	__( 'Declined', 'evo-support' );
	__( 'Cancelled by the visitor', 'evo-support' );
	__( 'Declined by itself', 'evo-support' );
	/* translators: %d: how many hours */
	_x( '%d h', 'How long a chat has waited, hours', 'evo-support' );
	/* translators: %d: how many days */
	_n( '%d day', '%d days', 1, 'evo-support' );
	/* translators: %s: the name of an AI agent */
	_x( '%s drafted a reply', 'A row: the AI agent that left a draft of the reply', 'evo-support' );
	_x( 'Draft', 'A row: an AI agent left a draft of the reply for the team to send', 'evo-support' );
	__( 'Your draft', 'evo-support' );
	_x( 'Draft', 'A row: the member began a reply here and did not send it', 'evo-support' );
	/* translators: %s: the name of a tool */
	_x( 'Approve %s', 'A tool the assistant asks to run', 'evo-support' );
	__( 'An email came back', 'evo-support' );
	__( 'Handed to the team', 'evo-support' );
	__( 'AI answering', 'evo-support' );
	__( 'Asked for a person', 'evo-support' );
	_x( 'New', 'A chat nobody has answered yet', 'evo-support' );
	_x( 'Your turn', 'A chat whose visitor wrote after the team', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Waiting on %s', 'A chat waiting on the visitor to answer an email', 'evo-support' );
	/* translators: %s: the first name of a team member */
	_x( 'With %s', 'A chat with a team member', 'evo-support' );
	/* translators: %s: the first name of who wrote the message */
	_x( '%s:', 'Before the last message of a chat, the member who wrote it', 'evo-support' );
	__( 'Sent a photo', 'evo-support' );
	__( 'Closed by you', 'evo-support' );
	/* translators: %s: the first name of a team member */
	_x( 'Closed by %s', 'Who closed the chat', 'evo-support' );
	__( 'On the site', 'evo-support' );
	__( 'Left the site', 'evo-support' );
	__( 'Search the inbox', 'evo-support' );
	__( 'Names, emails, messages, numbers', 'evo-support' );
	__( 'Filter by website and department', 'evo-support' );
	__( 'Filter by website', 'evo-support' );
	__( 'Filter by department', 'evo-support' );
	_x( 'Filter', 'The button of the filters of the inbox', 'evo-support' );
	/* translators: %d: how many */
	_x( 'Both %d', 'Chats and tickets in the inbox, how many are open', 'evo-support' );
	/* translators: %d: how many */
	_x( 'Chats %d', 'Chats alone in the inbox, how many are open', 'evo-support' );
	/* translators: %d: how many */
	_x( 'Tickets %d', 'Tickets alone in the inbox, how many are open', 'evo-support' );
	_x( 'Chats or tickets', 'Show both or one kind in the inbox', 'evo-support' );
	_x( 'Mine', 'Chats with me', 'evo-support' );
	_x( 'To approve', 'Chats with a request of the assistant', 'evo-support' );
	_x( 'Unassigned', 'Chats with nobody', 'evo-support' );
	_x( 'Closed', 'Closed chats', 'evo-support' );
	_x( 'Answered by AI', 'Tickets with a fast reply by AI', 'evo-support' );
	__( 'Inbox', 'evo-support' );
	__( 'Show', 'evo-support' );
	/* translators: 1: the name of a filter, 2: how many */
	_x( '%1$s %2$d', 'A filter of the chats and how many it has', 'evo-support' );
	_x( 'Newest first', 'How the inbox is sorted', 'evo-support' );
	_x( 'Queue', 'The line over the chats and tickets under the live chats', 'evo-support' );
	/* translators: %d: how many */
	_x( 'Queue %d', 'The line over the chats and tickets under the live chats, how many', 'evo-support' );
	__( 'Nobody is at the inbox, so visitors see the team is away. You are online again as you move', 'evo-support' );
	_x( 'Away, nobody is here', 'The member, online by their switch with nobody at the inbox', 'evo-support' );
	__( 'Your profile', 'evo-support' );
	/* translators: %s: what being online means */
	_x( 'Online. %s', 'The switch of the member, what being online means', 'evo-support' );
	__( 'Sound on. A new chat or message plays a sound. Click to turn it off', 'evo-support' );
	__( 'Sound off. Click to turn it on and hear it', 'evo-support' );
	__( 'Sound', 'evo-support' );
	__( 'Visitors see you are here, with the phone locked too', 'evo-support' );
	__( 'Visitors see you are here while the app is open', 'evo-support' );
	/* translators: %s: the first name of the team member */
	_x( '%s (you)', 'The member looking, by name', 'evo-support' );
	/* translators: %s: a day and a time */
	_x( 'Waiting since %s', 'A chat, the time its visitor began to wait', 'evo-support' );
	__( 'Live now', 'evo-support' );
	/* translators: %d: how many */
	_x( 'Live now %d', 'The line over the chats whose visitor is on the site, how many', 'evo-support' );
	__( 'Show fewer', 'evo-support' );
	/* translators: %d: how many more */
	_n( '%d more', '%d more', 1, 'evo-support' );
	/* translators: %d: how many chats */
	_n( '%d chat waiting', '%d chats waiting', 1, 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Invite %s to chat', 'The visitor, by their first name', 'evo-support' );
	__( 'Close without inviting', 'evo-support' );
	__( 'Send the invitation', 'evo-support' );
	__( 'What to say', 'evo-support' );
	__( 'Shown in the corner of their page, with your photo. They answer it or close it.', 'evo-support' );
	__( 'The site did not answer. Check your connection and try again.', 'evo-support' );
	/* translators: %s: a time */
	_x( 'Checked again at %s, still refused.', 'The mailbox notice, a time', 'evo-support' );
	__( 'Checking…', 'evo-support' );
	__( 'Check again', 'evo-support' );
	__( 'Open settings', 'evo-support' );
	/* translators: 1: an email address, 2: a time */
	_x( 'Sent again to %1$s at %2$s', 'A reply sent again: the address, a time', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'Sent again to %s', 'A reply sent again: the address', 'evo-support' );
	__( 'This address looks wrong. Check it and send again.', 'evo-support' );
	__( 'This is the address that came back. Change it to send again.', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'This address looks wrong. Did you mean %s?', 'An email address', 'evo-support' );
	__( 'The email came back', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'The email to %s came back:', 'A bounced email: the address', 'evo-support' );
	/* translators: 1: why the email came back, 2: the first name of the visitor */
	_x( '%1$s. %2$s has not seen this reply.', 'A bounced email: why, the visitor', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'The email of %s', 'The visitor', 'evo-support' );
	__( 'Send again', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'Use %s', 'A suggested email address', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'The address changes for %s too, so the next emails go there.', 'The visitor', 'evo-support' );
	__( 'Edit the address', 'evo-support' );
	_x( 'Settings, Files takes no file of this kind from visitors.', 'Why a file of an email was not kept', 'evo-support' );
	_x( 'It is larger than visitors may send, as Settings, Files says.', 'Why a file of an email was not kept', 'evo-support' );
	_x( 'Visitors may send no files, as Settings, Files says.', 'Why a file of an email was not kept', 'evo-support' );
	_x( 'The email brought more files than one email may.', 'Why a file of an email was not kept', 'evo-support' );
	_x( 'The email was too large to read whole.', 'Why a file of an email was not kept', 'evo-support' );
	_x( 'The held emails had no room left for files.', 'Why a file of an email was not kept', 'evo-support' );
	_x( 'It could not be saved.', 'Why a file of an email was not kept', 'evo-support' );
	_n( 'A file of this email was not kept', 'Files of this email were not kept', 1, 'evo-support' );
	/* translators: %s: the first name of who sent the email */
	_x( '%s was not told. Ask them to send it again, or a link to it.', 'Files of an email that were not kept', 'evo-support' );
	__( 'just now', 'evo-support' );
	/* translators: %d: how many minutes */
	_n( '%d minute ago', '%d minutes ago', 1, 'evo-support' );
	/* translators: %d: how many hours */
	_n( '%d hour ago', '%d hours ago', 1, 'evo-support' );
	/* translators: %d: how many days */
	_n( '%d day ago', '%d days ago', 1, 'evo-support' );
	__( 'The way out of this address refused its key or password.', 'evo-support' );
	__( 'The way out of this address does not allow sending from it yet.', 'evo-support' );
	__( 'The way out of this address reached its limit. It is tried again in the next hour.', 'evo-support' );
	__( 'The way out of this address did not answer. It is tried again in a few minutes.', 'evo-support' );
	__( 'The way out of this address did not take it.', 'evo-support' );
	__( 'Sent with the WordPress mail of this site', 'evo-support' );
	__( 'Waiting to send', 'evo-support' );
	/* translators: %s: a time */
	_x( 'Tried at %s.', 'An answer that waits: when it was tried', 'evo-support' );
	__( 'Send with the site mail', 'evo-support' );
	/* translators: %s: how long ago, such as 5 minutes ago */
	_x( 'Opened %s', 'An answer by email: how long ago it was opened', 'evo-support' );
	/* translators: %s: when it was opened, such as Opened 5 minutes ago */
	_x( '%s, no reply yet', 'An answer by email opened with no reply since', 'evo-support' );
	__( 'Opens are approximate: some mail apps load the pictures of an email before anyone reads it, and some never load them.', 'evo-support' );
	__( 'Delivered', 'evo-support' );
	__( 'Marked as spam by the reader', 'evo-support' );
	__( 'Sent by email', 'evo-support' );
	__( 'Push on this device', 'evo-support' );
	__( 'This browser said no to notifications. Allow them in its site settings, then try again.', 'evo-support' );
	__( 'Get a push on this device when a chat needs you and the inbox is closed.', 'evo-support' );
	__( 'Allow', 'evo-support' );
	__( 'there', 'evo-support' );
	__( 'your order', 'evo-support' );
	__( 'this page', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'first name %s', 'What a saved reply filled in', 'evo-support' );
	/* translators: %s: the number of an order */
	_x( 'order %s', 'What a saved reply filled in', 'evo-support' );
	/* translators: %s: the title of a page */
	_x( 'page %s', 'What a saved reply filled in', 'evo-support' );
	/* translators: 1: the title of a saved reply, 2: what was filled in, such as first name Anna */
	_x( 'From “%1$s”, with the %2$s filled in. Change anything before sending.', 'A saved reply put in: its title, what was filled in', 'evo-support' );
	__( ' and the ', 'evo-support' );
	/* translators: %s: the title of a saved reply */
	_x( 'From “%s”. Change anything before sending.', 'A saved reply put in: its title', 'evo-support' );
	__( 'Saved replies', 'evo-support' );
	__( 'Search saved replies', 'evo-support' );
	/* translators: %s: the words typed after the slash */
	_x( 'Searching for “%s”', 'The words after the slash', 'evo-support' );
	__( 'Type a word after / to search', 'evo-support' );
	__( 'No saved replies yet.', 'evo-support' );
	__( 'No saved reply has these words.', 'evo-support' );
	__( 'Other replies', 'evo-support' );
	__( 'Only yours', 'evo-support' );
	__( 'to choose,', 'evo-support' );
	__( 'Enter', 'evo-support' );
	__( 'to put it in,', 'evo-support' );
	__( 'Esc', 'evo-support' );
	__( 'to close', 'evo-support' );
	__( 'Manage saved replies', 'evo-support' );
	__( 'Signed in', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'Signed in on %s', 'A website', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'Guest of %s, email given in the chat', 'A website', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'Guest of %s', 'A website', 'evo-support' );
	__( 'Guest, named by their email', 'evo-support' );
	__( 'Guest, not signed in', 'evo-support' );
	__( 'Could not answer, the key was refused', 'evo-support' );
	__( 'Could not answer, the account has no credit left', 'evo-support' );
	__( 'Could not answer, the model is not available', 'evo-support' );
	__( 'Could not answer, the provider did not answer', 'evo-support' );
	__( 'Could not answer', 'evo-support' );
	/* translators: 1: a day, 2: a time */
	_x( '%1$s, %2$s', 'A day, a time', 'evo-support' );
	/* translators: 1: where the visitor is, 2: the time there, such as 14:05 */
	_x( '%1$s · %2$s there', 'Where a visitor is, then their time there', 'evo-support' );
	__( 'Wrote by email', 'evo-support' );
	__( 'Wrote through a form', 'evo-support' );
	__( 'This address looks wrong. Check it and save again.', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'Replies go to %s now', 'The email of a customer, changed', 'evo-support' );
	__( 'The email could not be saved. Try again.', 'evo-support' );
	__( 'The email of the customer', 'evo-support' );
	__( 'Change the email of the customer', 'evo-support' );
	__( 'Change', 'evo-support' );
	__( 'No email yet', 'evo-support' );
	__( 'Could you leave your email, so we can write back if you leave the site?', 'evo-support' );
	__( 'Ask for it', 'evo-support' );
	__( 'Add the email of the customer', 'evo-support' );
	/* translators: %d: how many answers */
	_n( '%d answer', '%d answers', 1, 'evo-support' );
	/* translators: 1: how many answers, 2: the cost in US dollars */
	_n( '%1$d answer, %2$s', '%1$d answers, %2$s', 1, 'evo-support' );
	/* translators: 1: the name of the assistant, 2: how many answers, such as 3 answers */
	_x( '%1$s, %2$s', 'The assistant of a chat: its name, then its answers', 'evo-support' );
	__( 'Not used', 'evo-support' );
	/* translators: %d: how many files */
	_n( '%d file', '%d files', 1, 'evo-support' );
	__( 'Topics', 'evo-support' );
	__( 'Assistant', 'evo-support' );
	__( 'Files', 'evo-support' );
	__( 'Started', 'evo-support' );
	/* translators: 1: when the chat started, 2: the title of the page */
	_x( '%1$s on %2$s', 'When a chat started, the page', 'evo-support' );
	__( 'Calls', 'evo-support' );
	__( 'Rating', 'evo-support' );
	__( 'Earlier conversations', 'evo-support' );
	__( 'None', 'evo-support' );
	/* translators: %s: a support address */
	_x( 'To %s', 'The support address an email came to', 'evo-support' );
	/* translators: 1: how many chats, 2: the name of a website */
	_n( '%1$d chat on %2$s, same email', '%1$d chats on %2$s, same email', 1, 'evo-support' );
	__( 'This ticket', 'evo-support' );
	__( 'This visit', 'evo-support' );
	__( 'Last visit', 'evo-support' );
	/* translators: %d: how many pages */
	_n( '%d page', '%d pages', 1, 'evo-support' );
	_x( 'Now', 'A page the visitor is on now', 'evo-support' );
	__( 'Past visits', 'evo-support' );
	/* translators: %d: the number of a ticket */
	_x( 'Ticket %d', 'A ticket by its number', 'evo-support' );
	/* translators: %d: the number of a chat */
	_x( 'Chat %d', 'A chat by its number', 'evo-support' );
	/* translators: 1: the name of the assistant, 2: how many answers, 3: the name of the visitor */
	_n( '%1$s, %2$d answer, then %3$s asked for a person', '%1$s, %2$d answers, then %3$s asked for a person', 1, 'evo-support' );
	/* translators: 1: the name of the assistant, 2: how many answers */
	_n( '%1$s, %2$d answer, then it handed the chat to the team', '%1$s, %2$d answers, then it handed the chat to the team', 1, 'evo-support' );
	/* translators: 1: the name of the assistant, 2: how many answers */
	_n( '%1$s, %2$d answer, then it could not answer', '%1$s, %2$d answers, then it could not answer', 1, 'evo-support' );
	/* translators: 1: the name of the assistant, 2: how many answers */
	_n( '%1$s, %2$d answer', '%1$s, %2$d answers', 1, 'evo-support' );
	__( 'The assistants in this chat', 'evo-support' );
	__( 'In all, in US dollars', 'evo-support' );
	__( 'This chat', 'evo-support' );
	__( 'Reopen the chat', 'evo-support' );
	__( 'With the team', 'evo-support' );
	__( 'Not rated', 'evo-support' );
	/* translators: %d: how many orders */
	_n( '%d order', '%d orders', 1, 'evo-support' );
	__( 'Loading the folder', 'evo-support' );
	__( 'Loading the messages', 'evo-support' );
	__( 'Loading the details', 'evo-support' );
	__( 'Loading the visit', 'evo-support' );
	/* translators: %d: the number of a ticket */
	_x( 'Ticket %d is in Spam now.', 'A toast, the number', 'evo-support' );
	__( 'The chat is in Spam now.', 'evo-support' );
	/* translators: %s: an email address or a domain */
	_x( 'New emails from %s go to Spam too.', 'A toast, an address or a domain', 'evo-support' );
	/* translators: %d: the number of a ticket */
	_x( 'Ticket %d is back. Its sender is no longer held.', 'A toast, the number', 'evo-support' );
	__( 'The chat is back. Its visitor is no longer held.', 'evo-support' );
	_x( 'Waiting', 'A Status: the ticket waits on its visitor', 'evo-support' );
	_x( 'Snoozed', 'A Status: the ticket comes back on a date', 'evo-support' );
	_x( 'Solved', 'A Status: the ticket is solved', 'evo-support' );
	_x( 'Closed', 'A Status: the chat is closed', 'evo-support' );
	_x( 'Open', 'A Status: the team answers', 'evo-support' );
	__( 'Status', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Waiting on %s', 'A Status: the ticket waits on its visitor', 'evo-support' );
	_x( 'Me', 'Assign to: the member answering', 'evo-support' );
	/* translators: %d: the number of a ticket */
	__( 'Ticket %d is open, for the team to answer.', 'evo-support' );
	/* translators: 1: the number of a ticket, 2: the name of the visitor */
	__( 'Ticket %1$d waits on %2$s now.', 'evo-support' );
	_x( 'Snooze until', 'A Status: the ticket comes back on a date', 'evo-support' );
	_x( 'Closed, with no email', 'A Status: the ticket is solved with no email to its visitor', 'evo-support' );
	/* translators: %d: the number of a ticket */
	__( 'Ticket %d is closed. No email went.', 'evo-support' );
	/* translators: %s: a status, such as Open */
	_x( 'Status %s. Change it', 'The Status of a ticket or chat', 'evo-support' );
	/* translators: 1: tags, 2: the last tag */
	_x( '%1$s and %2$s', 'The last two of a list of tags', 'evo-support' );
	_x( 'made it a chat', 'What a rule of a form set', 'evo-support' );
	_x( 'made it a note', 'What a rule of a form set', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'department %s', 'What a rule of a form set, a department', 'evo-support' );
	/* translators: %s: a priority, such as High */
	_x( 'priority %s', 'What a rule of a form set, a priority', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'given to %s', 'What a rule of a form set, a team member', 'evo-support' );
	/* translators: %s: the name of a tag */
	_x( 'tag %s', 'What a rule of a form set, a tag', 'evo-support' );
	/* translators: %s: the names of tags */
	_x( 'tags %s', 'What a rule of a form set, its tags', 'evo-support' );
	/* translators: %s: the name of a tag */
	_x( 'the tag %s', 'Tags a team member changed, one', 'evo-support' );
	/* translators: %s: the names of tags */
	_x( 'the tags %s', 'Tags a team member changed, several', 'evo-support' );
	/* translators: 1: the tags added, such as the tag Refund, 2: the tags taken off */
	_x( 'You added %1$s and took off %2$s', 'An event in the inbox: tags, tags', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the tags added, such as the tag Refund, 3: the tags taken off */
	_x( '%1$s added %2$s and took off %3$s', 'An event in the inbox: a team member, tags, tags', 'evo-support' );
	/* translators: %s: the tags added, such as the tag Refund */
	_x( 'You added %s', 'An event in the inbox, tags', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the tags added, such as the tag Refund */
	_x( '%1$s added %2$s', 'An event in the inbox: a team member, tags', 'evo-support' );
	/* translators: %s: the tags taken off, such as the tag Refund */
	_x( 'You took off %s', 'An event in the inbox, tags', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the tags taken off, such as the tag Refund */
	_x( '%1$s took off %2$s', 'An event in the inbox: a team member, tags', 'evo-support' );
	/* translators: 1: the number of the rule, 2: what it set, such as priority High */
	_x( 'Rule %1$d fitted: %2$s', 'An event in the inbox: the place of a rule of the form among its rules, what it set', 'evo-support' );
	/* translators: %s: what the rule set, such as priority High */
	_x( 'A rule of the form fitted: %s', 'An event in the inbox, what a rule set', 'evo-support' );
	__( 'Tags', 'evo-support' );
	/* translators: %d: how many more tags */
	_x( '+%d', 'How many more tags a row has', 'evo-support' );
	/* translators: %s: the name of a tag */
	_x( 'Remove the tag %s', 'A tag', 'evo-support' );
	__( 'Add a tag', 'evo-support' );
	__( 'Tags in use', 'evo-support' );
	__( 'Tag', 'evo-support' );
	__( 'Any tag', 'evo-support' );
	__( 'Blocked · the chat is closed', 'evo-support' );
	__( 'Take over', 'evo-support' );
	_x( 'Online', 'A visitor on the site', 'evo-support' );
	__( 'Back to the chats', 'evo-support' );
	_x( 'AI replied', 'A ticket with a fast reply by AI', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Call %s', 'The visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'About %s', 'The visitor', 'evo-support' );
	__( 'The assistant is answering.', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Chat with %s', 'The visitor', 'evo-support' );
	__( 'The assistant is answering. Reply or take over to answer yourself.', 'evo-support' );
	/* translators: %s: the address of the page they are on */
	_x( 'Online, on %s', 'A visitor online, the page they are on', 'evo-support' );
	/* translators: %s: where the visitor is, such as On the site */
	_x( '%s · answers by email', 'Where the visitor is, then that replies go by email', 'evo-support' );
	__( 'Starred. Take the star away', 'evo-support' );
	__( 'Star it', 'evo-support' );
	__( 'Starred', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Reply to %s', 'The folded reply of a ticket, the visitor', 'evo-support' );
	__( 'Add a note', 'evo-support' );
	_x( 'Deleted', 'A chat or ticket in the folder Deleted', 'evo-support' );
	_x( 'Spam', 'A chat or ticket marked as spam', 'evo-support' );
	__( 'the search', 'evo-support' );
	/* translators: %s: the name of a folder of the inbox */
	_x( 'Back to %s', 'Back to a folder of the inbox', 'evo-support' );
	/* translators: %s: the name of a folder of the inbox */
	_x( 'Back to %s, it stays as it is. Esc', 'Back to a folder of the inbox', 'evo-support' );
	/* translators: %s: the name of a folder of the inbox */
	_x( 'Newer in %s', 'The conversation before in a folder', 'evo-support' );
	/* translators: %s: the name of a folder of the inbox */
	_x( 'Newer in %s. K', 'The conversation before in a folder', 'evo-support' );
	/* translators: %s: the name of a folder of the inbox */
	_x( 'Older in %s', 'The conversation after in a folder', 'evo-support' );
	/* translators: %s: the name of a folder of the inbox */
	_x( 'Older in %s. J', 'The conversation after in a folder', 'evo-support' );
	__( 'Voice call', 'evo-support' );
	__( 'Video call', 'evo-support' );
	__( 'Close the transfer', 'evo-support' );
	__( 'Transfer to a department', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Block %s', 'A visitor', 'evo-support' );
	/* translators: 1: the number of a ticket, 2: the first name of a team member */
	_x( 'Ticket %1$d is with %2$s now.', 'A toast: the number, a team member', 'evo-support' );
	/* translators: %d: the number of a ticket */
	_x( 'Ticket %d is with nobody now.', 'A toast, the number', 'evo-support' );
	_x( 'About', 'Opens the details of the visitor', 'evo-support' );
	__( 'Came straight to the team, the assistant is off', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( '%s sees in their chat', 'Over the words the visitor was told, the visitor', 'evo-support' );
	__( 'Earlier messages', 'evo-support' );
	/* translators: %s: the first name of a team member */
	_x( '%s is writing a note', 'A team member writing a note', 'evo-support' );
	/* translators: %s: the first name of who is typing */
	_x( '%s is writing', 'Someone is typing', 'evo-support' );
	/* translators: 1: a day, 2: a time */
	_x( '%1$s, %2$s', 'When an email of a ticket came: the day, the time', 'evo-support' );
	/* translators: %d: how many files */
	_n( '%d file not kept', '%d files not kept', 1, 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'wrote · waiting on %s', 'What a member did in a ticket, after their name: the visitor', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'replied · waiting on %s', 'What a member did in a ticket, after their name: the visitor', 'evo-support' );
	_x( 'wrote · still open', 'What a member did in a ticket, after their name', 'evo-support' );
	_x( 'replied · still open', 'What a member did in a ticket, after their name', 'evo-support' );
	_x( 'wrote · solved', 'What a member did in a ticket, after their name', 'evo-support' );
	_x( 'replied · solved', 'What a member did in a ticket, after their name', 'evo-support' );
	_x( 'wrote', 'What someone did in a ticket, after their name', 'evo-support' );
	_x( 'replied', 'What a member did in a ticket, after their name', 'evo-support' );
	__( 'In the chat', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'From %s', 'The address an email came from', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'To %s', 'The address an answer went to', 'evo-support' );
	/* translators: %s: email addresses */
	_x( 'Cc %s', 'Who else an email goes to', 'evo-support' );
	/* translators: %s: email addresses */
	_x( 'Bcc %s', 'Who else an email goes to, unseen', 'evo-support' );
	/* translators: %s: how many requests */
	_n( '%s request', '%s requests', 1, 'evo-support' );
	__( 'Came back', 'evo-support' );
	__( 'Read', 'evo-support' );
	__( 'Shown when they come back', 'evo-support' );
	__( 'Sent', 'evo-support' );
	__( 'AI agent, over MCP', 'evo-support' );
	_x( 'Now', 'A message just sent', 'evo-support' );
	/* translators: %s: the name of an identity, as Support */
	_x( 'as %s', 'A reply the visitor read under another name', 'evo-support' );
	/* translators: 1: the email address it came from, 2: the email address it came to */
	_x( '%1$s to %2$s', 'An email: the address it came from, the address it came to', 'evo-support' );
	/* translators: %s: a support address */
	_x( 'To %s', 'The support address an email of a ticket came to', 'evo-support' );
	/* translators: %s: the name of who wrote the email */
	_x( 'Email from %s', 'An email in a ticket, who wrote it', 'evo-support' );
	__( 'Note by you · only the team sees it', 'evo-support' );
	/* translators: %s: the first name of a team member */
	_x( 'Note by %s · only the team sees it', 'A note, its author', 'evo-support' );
	__( 'Hide the whole email', 'evo-support' );
	__( 'Show the whole email', 'evo-support' );
	/* translators: 1: a time, 2: the address it came from, such as From anna@example.com */
	_x( '%1$s · %2$s', 'A message, its time and where it came from', 'evo-support' );
	__( 'React to this message', 'evo-support' );
	__( 'Not sent', 'evo-support' );
	__( 'Emailed', 'evo-support' );
	/* translators: 1: a time, 2: whether it was read, such as Read */
	_x( '%1$s · %2$s', 'A message, its time and whether it was read', 'evo-support' );
	__( 'Answered from', 'evo-support' );
	__( 'Retry', 'evo-support' );
	__( 'Article', 'evo-support' );
	__( 'Article, public', 'evo-support' );
	__( 'Article, for the assistant alone', 'evo-support' );
	__( 'Page', 'evo-support' );
	__( 'Post', 'evo-support' );
	__( 'Product', 'evo-support' );
	__( 'File', 'evo-support' );
	__( 'Question with its answer', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'Page of %s', 'A source of an answer: a page of another website', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'Search at %s, read when it answered', 'A source of an answer: a live search at a website', 'evo-support' );
	_x( 'Sources', 'What an answer of the assistant was drawn from', 'evo-support' );
	__( 'Private', 'evo-support' );
	_x( 'Edit', 'A source of an answer', 'evo-support' );
	/* translators: %s: the sources the visitor was shown */
	_x( 'The visitor saw: %s. A private source is never named to visitors', 'Answered from, the sources a visitor was shown', 'evo-support' );
	__( 'The visitor saw no source. A private source is never named to visitors', 'evo-support' );
	__( 'Only the team sees notes', 'evo-support' );
	__( 'Reopen to reply', 'evo-support' );
	__( 'Writing here takes the chat over from the assistant. A request still waiting is then yours to approve or decline.', 'evo-support' );
	/* translators: 1: the address of a website, 2: the first name of the visitor, 3: the first name of a team member, 4: the name of the website */
	_x( 'In the chat on %1$s, where %2$s is now. If they leave, by email from %3$s at %4$s.', 'A website, the visitor, the team member, the website', 'evo-support' );
	/* translators: 1: the address of a website, 2: the first name of the visitor */
	_x( 'In the chat on %1$s, where %2$s is now', 'A website, the visitor', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'In the chat, %s is on the site', 'The visitor', 'evo-support' );
	/* translators: 1: the email address of the visitor, 2: their first name */
	_x( 'By email to %1$s, as %2$s left the site', 'The address, the visitor', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( '%s sees it on coming back', 'The visitor', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Reply to %s', 'The visitor', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Write a note for the team. %s does not see it.', 'The visitor', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Reply to %s, or type / for saved replies', 'The visitor', 'evo-support' );
	/* translators: %s: who wrote the words, such as A draft by the assistant */
	_x( '%s. Read it before you send it.', 'Words of the AI put in the reply: who wrote them', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'Sent to %s alone. Nothing went to the visitor.', 'A toast: the address of the member', 'evo-support' );
	__( 'Emails this reply to you alone, as the visitor would get it. The visitor gets nothing and the reply stays here.', 'evo-support' );
	__( 'Sending', 'evo-support' );
	__( 'Send to me', 'evo-support' );
	__( 'Add the note', 'evo-support' );
	__( 'More ways to send', 'evo-support' );
	_x( 'Ctrl Enter', 'The keys to send and close', 'evo-support' );
	__( 'Send and make it a ticket', 'evo-support' );
	__( 'Send and next', 'evo-support' );
	__( 'Send and stay', 'evo-support' );
	__( 'Send and back to the folder', 'evo-support' );
	__( 'Send and solve', 'evo-support' );
	__( 'Send and keep it open', 'evo-support' );
	__( 'Attach a photo or file', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'By email, as %s left the site', 'The visitor', 'evo-support' );
	/* translators: %d: how many files */
	_n( '%d file added, add more', '%d files added, add more', 1, 'evo-support' );
	__( 'An AI assistant of the site drafts a reply as you describe it, or improves what you wrote', 'evo-support' );
	__( 'Writing', 'evo-support' );
	__( 'Replying as', 'evo-support' );
	__( 'Enter adds it', 'evo-support' );
	__( '⌘ Enter sends', 'evo-support' );
	__( 'Ctrl Enter sends', 'evo-support' );
	__( 'Enter sends', 'evo-support' );
	_x( 'Waiting on them', 'A state of a ticket', 'evo-support' );
	/* translators: %s: a short day, such as Mon */
	_x( 'Snoozed until %s', 'A state of a ticket: a short day', 'evo-support' );
	_x( 'Solved', 'A state of a ticket', 'evo-support' );
	_x( 'Open', 'A state of a ticket', 'evo-support' );
	/* translators: %d: how many minutes */
	_x( '%d min', 'A length of time, minutes', 'evo-support' );
	/* translators: %d: how many hours */
	_x( '%d h', 'A length of time, hours', 'evo-support' );
	/* translators: %s: how long, such as 5 min */
	_x( 'overdue %s', 'A row of the inbox past its time to answer, how long', 'evo-support' );
	/* translators: %s: how long, such as 5 min */
	_x( 'due in %s', 'A row of the inbox, the time left to answer it', 'evo-support' );
	__( 'A form', 'evo-support' );
	_x( 'A ticket', 'The kind of a row of the inbox', 'evo-support' );
	_x( 'A chat', 'The kind of a row of the inbox', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Waits on %s', 'The visitor', 'evo-support' );
	/* translators: %s: a day */
	_x( 'Comes back %s', 'A day', 'evo-support' );
	__( 'Not counted', 'evo-support' );
	/* translators: 1: a time, 2: how long, such as 5 min */
	_x( '%1$s, overdue %2$s', 'A time, how long ago', 'evo-support' );
	/* translators: 1: a time, 2: how long, such as 5 min */
	_x( '%1$s, in %2$s', 'A time, how long from now', 'evo-support' );
	_x( 'Tomorrow', 'A day ahead', 'evo-support' );
	/* translators: %s: the name of a form */
	_x( 'Form, %s', 'Where a ticket came from, a form', 'evo-support' );
	__( 'By the team', 'evo-support' );
	__( 'From a chat', 'evo-support' );
	_x( 'by email', 'Where a ticket came from', 'evo-support' );
	_x( 'by the team', 'Where a ticket came from', 'evo-support' );
	/* translators: 1: the number of a ticket, 2: its subject */
	_x( '#%1$d %2$s', 'A ticket number, its subject', 'evo-support' );
	_x( 'with no source', 'Why a fast reply by AI was not sent', 'evo-support' );
	_x( 'a topic it never answers', 'Why a fast reply by AI was not sent', 'evo-support' );
	_x( 'High priority', 'Why a fast reply by AI was not sent', 'evo-support' );
	_x( 'over 2,000 characters', 'Why a fast reply by AI was not sent', 'evo-support' );
	_x( 'with files it does not read', 'Why a fast reply by AI was not sent', 'evo-support' );
	_x( 'a sender it answered today', 'Why a fast reply by AI was not sent', 'evo-support' );
	_x( 'a sender with another ticket the team answers', 'Why a fast reply by AI was not sent', 'evo-support' );
	_x( 'inside office hours', 'Why a fast reply by AI was not sent', 'evo-support' );
	_x( 'its spend of the month reached', 'Why a fast reply by AI was not sent', 'evo-support' );
	_x( 'its provider did not answer', 'Why a fast reply by AI was not sent', 'evo-support' );
	_x( 'handed over by the assistant', 'Why a fast reply by AI was not sent', 'evo-support' );
	_x( 'the email did not go', 'Why a fast reply by AI was not sent', 'evo-support' );
	_x( 'no automatic reply to an address named only in Reply-To', 'Why a fast reply by AI was not sent', 'evo-support' );
	_x( 'paused or without its key', 'Why a fast reply by AI was not sent', 'evo-support' );
	__( 'the person', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Helped, solved by %s', 'A ticket with a fast reply by AI, the person', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'AI replied, %s asked for a person', 'A ticket with a fast reply by AI, the person', 'evo-support' );
	_x( 'AI replied, then the team', 'A ticket with a fast reply by AI', 'evo-support' );
	/* translators: %s: why the assistant sent no fast reply */
	_x( 'Handed to the team: %s', 'A ticket the AI sent no fast reply to, why', 'evo-support' );
	_x( 'Flagged', 'A fast reply by AI the team flagged', 'evo-support' );
	/* translators: 1: how many, 2: why the assistant sent no fast reply */
	_x( '%1$d %2$s', 'How many fast replies by AI were not sent, and why', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( 'Answered by AI, %s', 'The fast replies by AI of a month, its name', 'evo-support' );
	__( 'Fast replies', 'evo-support' );
	/* translators: 1: how many were sent, 2: how many helped, 3: how many the team answered, 4: how many are still open */
	_n( '%1$d sent, %2$d of them helped and solved by the person, %3$d replied to and with the team, %4$d still open with no reply', '%1$d sent, %2$d of them helped and solved by the person, %3$d replied to and with the team, %4$d still open with no reply', 1, 'evo-support' );
	__( 'None sent this month yet', 'evo-support' );
	__( 'Handed straight to the team', 'evo-support' );
	/* translators: 1: how many, 2: each reason with its count */
	_x( '%1$d, of them %2$s', 'Fast replies by AI not sent: how many, then each reason with its count', 'evo-support' );
	__( 'None this month', 'evo-support' );
	__( 'Tomorrow', 'evo-support' );
	__( 'Snoozed until tomorrow. It is under Pending.', 'evo-support' );
	/* translators: %s: a day */
	__( 'Snoozed until %s. It is under Pending.', 'evo-support' );
	__( 'In a week', 'evo-support' );
	__( 'Solved. Writing again opens it.', 'evo-support' );
	/* translators: %d: how many days */
	_n( 'Solved. Writing again opens it for %d day.', 'Solved. Writing again opens it for %d days.', 1, 'evo-support' );
	__( 'Snooze', 'evo-support' );
	__( 'Snooze until', 'evo-support' );
	/* translators: %d: the number of a ticket */
	__( 'Ticket %d is open again.', 'evo-support' );
	__( 'Open again', 'evo-support' );
	__( 'Solve', 'evo-support' );
	__( 'Solved with no email to the visitor', 'evo-support' );
	_x( 'Close', 'Closes a ticket with no email', 'evo-support' );
	/* translators: %s: a priority, such as High */
	_x( 'Priority %s. The time to answer by follows it.', 'A toast, the priority', 'evo-support' );
	/* translators: %s: a day */
	_x( 'Snoozed until %s', 'A state of a ticket, a date', 'evo-support' );
	/* translators: %s: a support address */
	_x( 'An email to %s', 'Where a ticket came from, a support address', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'Email to %s', 'Where a ticket came from, an address', 'evo-support' );
	__( 'An email', 'evo-support' );
	/* translators: %s: the name of a form */
	_x( 'The form %s', 'Where a ticket came from, a form', 'evo-support' );
	/* translators: %s: the first name of a team member */
	_x( 'The team, by %s', 'Where a ticket came from, a team member', 'evo-support' );
	__( 'The team', 'evo-support' );
	/* translators: %s: the first name of a team member */
	_x( 'A chat, by %s', 'Where a ticket came from, a team member', 'evo-support' );
	__( 'A chat, by the site', 'evo-support' );
	__( 'State', 'evo-support' );
	__( 'From', 'evo-support' );
	__( 'Opened', 'evo-support' );
	/* translators: 1: the number of the request, 2: the email address of the visitor */
	_x( 'Your question is now request %1$d. We email you at %2$s when there is news, and you find it under Your chats.', 'An event in the chat: the number, the visitor email', 'evo-support' );
	/* translators: %d: the number of the request */
	_x( 'Your question is now request %d. Leave your email and we write to you when there is news.', 'An event in the chat, the number', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'waiting on %s', 'What follows a ticket, the visitor', 'evo-support' );
	/* translators: %s: a day */
	_x( 'snoozed until %s', 'What follows a ticket, a date', 'evo-support' );
	_x( 'kept open', 'What follows a ticket', 'evo-support' );
	/* translators: 1: the number of a ticket, 2: what it waits on, such as waiting on Anna */
	_x( 'Ticket %1$d, %2$s. It is under Tickets now.', 'A toast: the number, what follows', 'evo-support' );
	__( 'Keep it open', 'evo-support' );
	__( 'It waits on the team', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Wait for %s', 'The visitor', 'evo-support' );
	__( 'Until they answer', 'evo-support' );
	/* translators: %s: a day */
	_x( 'Snooze until %s', 'A date', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Or until %s writes', 'The visitor', 'evo-support' );
	/* translators: %d: the number the ticket gets */
	_x( 'Make it ticket %d', 'The number it gets', 'evo-support' );
	__( 'Subject', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'It starts as the first words of %s. Write what the team should read in the list.', 'The visitor', 'evo-support' );
	__( 'Then', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Tell %s', 'The visitor', 'evo-support' );
	/* translators: %d: the number of a ticket */
	_x( 'Ticket %d is on its way by email.', 'A toast, the number', 'evo-support' );
	__( 'Email', 'evo-support' );
	__( 'Their name', 'evo-support' );
	__( 'Your message', 'evo-support' );
	__( 'It goes by email, and the answer comes back to this ticket.', 'evo-support' );
	__( 'Wait for their answer', 'evo-support' );
	__( 'Mark it solved', 'evo-support' );
	/* translators: 1: the email address of the visitor, 2: the first name of the visitor */
	_x( 'In the chat, and by email to %1$s once %2$s leaves', 'The address, the visitor', 'evo-support' );
	/* translators: 1: the email address of the visitor, 2: the name of a team member, 3: the name of the site, 4: the support address before its @ */
	_x( 'By email to %1$s, from %2$s at %3$s <%4$s>', 'The address, the member, the site, the support address before its @', 'evo-support' );
	/* translators: 1: the email address of the visitor, 2: the name of a team member, 3: the name of the site */
	_x( 'By email to %1$s, from %2$s at %3$s', 'The address, the member, the site', 'evo-support' );
	/* translators: 1: the first name of a team member, 2: the name of the site */
	_x( '%1$s at %2$s', 'The sender of an email to a visitor', 'evo-support' );
	/* translators: 1: the email address of the visitor, 2: the sender, 3: the address the email goes as, 4: the support address */
	_x( 'By email to %1$s, from %2$s <%3$s>, replies come back to %4$s', 'The address, the sender, the address it goes as, the support address', 'evo-support' );
	/* translators: 1: the email address of the visitor, 2: the sender, 3: the address the email goes as */
	_x( 'By email to %1$s, from %2$s <%3$s>', 'The address, the sender, the address it goes as', 'evo-support' );
	/* translators: %s: the main support address */
	_x( '%s (main)', 'The main support address, in the From menu', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Answer %s by email, from', 'The visitor, then a menu of the support addresses', 'evo-support' );
	/* translators: 1: the address the site sends email as, 2: the support address */
	_x( 'The email goes as %1$s with %2$s to reply to, until that address passes its test in Settings, Email.', 'The site sender, the support address', 'evo-support' );
	/* translators: %s: the address the site sends email as */
	_x( 'sent as %s', 'The site sender an email goes as', 'evo-support' );
	_x( 'From', 'An email to a visitor: who it comes from', 'evo-support' );
	_x( 'Cc', 'Who else an email goes to, each seeing the others', 'evo-support' );
	_x( 'Bcc', 'Who else an email goes to, unseen by the others', 'evo-support' );
	_x( 'Cc Bcc', 'The link that opens Cc and Bcc of an email', 'evo-support' );
	__( 'Add Cc or Bcc', 'evo-support' );
	__( 'Add Cc', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Answer %s by email', 'The visitor', 'evo-support' );
	_x( 'To', 'An email to a visitor: who it goes to', 'evo-support' );
	/* translators: %s: the sender of the email */
	_x( 'from %s', 'An email to a visitor: the sender it comes from', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'by email, as %s left the site', 'The visitor', 'evo-support' );
	/* translators: 1: the name of the sender, 2: an email address */
	_x( '%1$s <%2$s>', 'A sender and the address an email comes from', 'evo-support' );
	/* translators: 1: the address the site sends email as, 2: the support address */
	_x( 'The mail of the site sends it as %1$s. Replies still come back to %2$s.', 'The site sender, the support address', 'evo-support' );
	__( 'Sent and solved.', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Sent. It waits on %s now.', 'A toast, the visitor', 'evo-support' );
	__( 'Sent.', 'evo-support' );
	/* translators: %s: the name of a form */
	_x( 'Sent the form %s', 'A form', 'evo-support' );
	__( 'Agreed', 'evo-support' );
	/* translators: %s: a time */
	_x( 'Agreed at %s', 'A consent of a form, a time', 'evo-support' );
	/* translators: %s: the words agreed to */
	_x( 'To the words: %s', 'A consent of a form, the words agreed to', 'evo-support' );
	__( 'Consent', 'evo-support' );
	/* translators: %s: how many seconds, such as 1.5 */
	_x( '%s s', 'Seconds a call took', 'evo-support' );
	/* translators: %s: a time */
	_x( 'tomorrow %s', 'A time', 'evo-support' );
	__( 'The assistant, from the chat', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Changed by %s', 'A value of a request', 'evo-support' );
	__( 'Changed by a member', 'evo-support' );
	__( 'The site, signed in', 'evo-support' );
	__( 'The site, the email they gave', 'evo-support' );
	__( 'The site, from their account', 'evo-support' );
	__( 'The site, their WordPress user', 'evo-support' );
	__( 'The site, the number of the chat', 'evo-support' );
	__( 'The site, their language', 'evo-support' );
	__( 'The assistant', 'evo-support' );
	/* translators: 1: the name of a team member, 2: a time */
	_x( 'Approved by %1$s at %2$s', 'A request of the assistant', 'evo-support' );
	/* translators: 1: the name of a team member, 2: a time */
	_x( 'Declined by %1$s at %2$s', 'A request of the assistant', 'evo-support' );
	__( 'Declined by itself, nobody answered in time', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Approved by %s, and it could not run', 'A request of the assistant', 'evo-support' );
	/* translators: 1: the name of an assistant, 2: what it asks the team to do, such as book a seat */
	_x( '%1$s asks to %2$s', 'A request of the assistant: its name, what it asks the team to do, such as book a seat', 'evo-support' );
	/* translators: 1: the name of an assistant, 2: what it asks */
	_x( '%1$s asks: %2$s', 'A request of the assistant: its name, what it asks', 'evo-support' );
	/* translators: %s: how many minutes */
	_n( 'decided in %s minute', 'decided in %s minutes', 1, 'evo-support' );
	/* translators: %s: a time, such as tomorrow 9:00 */
	_x( 'waits until %s', 'A request of the assistant', 'evo-support' );
	__( 'Running', 'evo-support' );
	__( 'Not done', 'evo-support' );
	__( 'Waiting for you', 'evo-support' );
	__( 'Waiting for the team', 'evo-support' );
	_x( ' or ', 'Between two names', 'evo-support' );
	__( 'An administrator approves', 'evo-support' );
	/* translators: 1: the names of who approves, 2: the name of a department */
	_x( '%1$s approves, for %2$s, or an administrator', 'Who approves a request: names, a department', 'evo-support' );
	/* translators: %s: the names of who approves */
	_x( '%s approves, or an administrator', 'Who approves a request', 'evo-support' );
	__( 'Approve with these values', 'evo-support' );
	/* translators: %s: one verb the assistant wrote, such as book */
	_x( 'Approve and %s', 'A button: what the request does, one verb the assistant wrote, such as book', 'evo-support' );
	__( 'Approve and run', 'evo-support' );
	__( 'Keep the values', 'evo-support' );
	__( 'Change the values', 'evo-support' );
	__( 'Decline the request', 'evo-support' );
	__( 'Back', 'evo-support' );
	__( 'A request of the assistant for the team', 'evo-support' );
	/* translators: %s: a time */
	_x( 'asked at %s', 'A request of the assistant', 'evo-support' );
	__( 'As the server describes it, pinned when it was turned on.', 'evo-support' );
	__( 'Value', 'evo-support' );
	__( 'What it will be', 'evo-support' );
	__( 'Set by', 'evo-support' );
	/* translators: 1: the name of a tool, 2: what it said */
	_x( 'Before it, %1$s said: %2$s', 'A request of the assistant: a tool, what it said', 'evo-support' );
	/* translators: %s: the name of an MCP server */
	_x( 'Running on %s', 'An MCP server', 'evo-support' );
	/* translators: %s: how long it ran, such as 2 seconds */
	_x( 'Ran in %s', 'A call of a tool', 'evo-support' );
	__( 'For the assistant:', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Why, for the assistant to tell %s. Only the team reads it as written.', 'A visitor', 'evo-support' );
	/* translators: %s: how many tools */
	_n( '%s tool failed', '%s tools failed', 1, 'evo-support' );
	/* translators: 1: how many tools, 2: the name of the first tool, 3: how long it ran, such as 2 seconds */
	_x( '%1$s tools: %2$s, %3$s, and a request', 'Under an answer of the assistant', 'evo-support' );
	__( 'A request for the team', 'evo-support' );
	/* translators: 1: the name of a tool, 2: how long it ran, such as 2 seconds */
	_x( '1 tool: %1$s, %2$s', 'Under an answer of the assistant', 'evo-support' );
	/* translators: 1: how many tools, 2: how long they ran, such as 2 seconds */
	_x( '%1$s tools, %2$s', 'Under an answer of the assistant', 'evo-support' );
	/* translators: 1: why the call failed, 2: a time, 3: the name of an MCP server, 4: a time */
	_x( '%1$s, the third failure since %2$s, so %3$s is paused until %4$s.', 'A call that failed: why, a time, an MCP server, a time', 'evo-support' );
	/* translators: 1: why the call failed, 2: a time */
	_x( '%1$s, the second failure since %2$s.', 'A call that failed: why, a time', 'evo-support' );
	__( 'Values', 'evo-support' );
	/* translators: %s: the values the site set */
	_x( 'Set by the site: %s', 'Values of a call', 'evo-support' );
	__( 'Result', 'evo-support' );
	/* translators: %s: what the AI model read */
	_x( 'The model read: %s', 'A call that failed', 'evo-support' );
	__( 'waiting for the team', 'evo-support' );
	/* translators: %s: the name of who approved */
	_x( 'approved by %s, ran', 'A call in the side', 'evo-support' );
	/* translators: %s: the name of who declined */
	_x( 'declined by %s', 'A call in the side', 'evo-support' );
	__( 'declined by itself', 'evo-support' );
	__( 'cancelled by the visitor', 'evo-support' );
	__( 'failed', 'evo-support' );
	__( 'ran', 'evo-support' );
	__( 'Tools in this chat', 'evo-support' );
	/* translators: %s: a time */
	_x( 'since %s', 'A request of the assistant', 'evo-support' );
	/* translators: 1: how many requests this chat made, 2: how many it may make, 3: how many calls it made, 4: how many it may make */
	_x( '%1$s of %2$s requests for the team this chat may make, %3$s of %4$s calls.', 'The limits of a chat', 'evo-support' );
	__( 'The values and results stay with the chat, and leave with it when it is deleted.', 'evo-support' );
	__( 'The assistant in this chat', 'evo-support' );
	/* translators: 1: the name of the assistant, 2: how many answers, such as 3 answers, 3: how many tool calls, such as 2 tool calls */
	_x( '%1$s, %2$s, %3$s', 'The assistant in a chat: its name, answers, calls', 'evo-support' );
	/* translators: %s: how many answers */
	_n( '%s answer', '%s answers', 1, 'evo-support' );
	/* translators: %s: how many tool calls */
	_n( '%s tool call', '%s tool calls', 1, 'evo-support' );
	/* translators: 1: how many answers, 2: a cost in US dollars */
	_n( 'In US dollars. Without the tools %1$s answer would have cost about %2$s.', 'In US dollars. Without the tools these %1$s answers would have cost about %2$s.', 1, 'evo-support' );
	/* translators: %s: the names of team members */
	_n( '%s is online', '%s are online', 1, 'evo-support' );
	__( 'nobody is online', 'evo-support' );
	/* translators: 1: the name of the assistant, 2: who is online */
	_x( '%1$s first, %2$s', 'A department: its assistant, who is online', 'evo-support' );
	/* translators: %s: who is online */
	_x( 'No assistant, %s', 'A department with no assistant: who is online', 'evo-support' );
	/* translators: %s: the names of the members of a department */
	_x( 'Its assistant reads the chat and the note, and answers next. %s are told, and it leaves your chats.', 'Transfer, the members of a department', 'evo-support' );
	/* translators: %s: the names of the members of a department */
	_x( '%s are told, and it leaves your chats.', 'Transfer, the members of a department', 'evo-support' );
	/* translators: 1: the name of an assistant, 2: the name of a department, 3: a time */
	_x( 'Moved by %1$s from %2$s at %3$s', 'A chat in a department: an assistant, a department, a time', 'evo-support' );
	/* translators: 1: the name of a department, 2: a time */
	_x( 'Moved by you from %1$s at %2$s', 'A chat in a department: a department, a time', 'evo-support' );
	__( 'Chosen by the visitor', 'evo-support' );
	__( 'By the page', 'evo-support' );
	__( 'The one the website offers', 'evo-support' );
	__( 'By the address the email was sent to', 'evo-support' );
	__( 'Where chats start', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'In %s', 'Assigned to: the members of a department', 'evo-support' );
	__( 'The rest of the team', 'evo-support' );
	__( 'A note for them, only the team sees it', 'evo-support' );
	__( 'Move the chat', 'evo-support' );
	__( 'Transfer', 'evo-support' );
	__( 'Close without moving', 'evo-support' );
	/* translators: %d: how many visitors */
	_n( '%d visitor on the site', '%d visitors on the site', 1, 'evo-support' );
	__( 'Your first chat lands here', 'evo-support' );
	__( 'Visitors write from the bubble on every page. Try it yourself to see what they see.', 'evo-support' );
	_x( 'Pick one to read it', 'The middle of the inbox with nothing open, in a view that is not a queue', 'evo-support' );
	_x( 'down and up the list', 'Keys of the inbox', 'evo-support' );
	_x( 'All caught up', 'The middle of the inbox with nothing in the queue', 'evo-support' );
	__( 'Nothing waits for an answer. New chats and emails show here as they come.', 'evo-support' );
	__( 'Nothing in this view waits for an answer.', 'evo-support' );
	_x( 'Up next', 'The chat or ticket the inbox opens next', 'evo-support' );
	_x( 'A live chat waits', 'The middle of the inbox with nothing open', 'evo-support' );
	/* translators: %d: how many live chats */
	_n( '%d live chat waits', '%d live chats wait', 1, 'evo-support' );
	/* translators: %d: how many */
	_n( '%d overdue in the queue', '%d overdue in the queue', 1, 'evo-support' );
	/* translators: %d: how many */
	_n( '%d more in the queue', '%d more in the queue', 1, 'evo-support' );
	/* translators: %d: how many */
	_n( '%d overdue', '%d overdue', 1, 'evo-support' );
	/* translators: %s: when it is due, such as due in 22 h */
	_x( 'The first %s', 'The middle of the inbox: when the first of the queue is due, as due in 22 h', 'evo-support' );
	/* translators: 1: how many, 2: when the first is due, such as due in 22 h */
	_n( '%1$d in the queue, the first %2$s', '%1$d in the queue, the first %2$s', 1, 'evo-support' );
	/* translators: %d: how many */
	_n( '%d in the queue', '%d in the queue', 1, 'evo-support' );
	_x( 'Nothing overdue', 'The middle of the inbox with nothing open', 'evo-support' );
	_x( 'Nobody yet', 'Who has a chat or ticket: nobody', 'evo-support' );
	_x( 'Yours', 'Who has a chat or ticket: the member looking', 'evo-support' );
	_x( 'Live now', 'Up next: a live chat', 'evo-support' );
	_x( 'Answer', 'Open the live chat that waits longest', 'evo-support' );
	__( 'Open', 'evo-support' );
	_x( 'a moment', 'In: Olena wrote a moment ago', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: how long, such as 5 min */
	_x( '%1$s wrote %2$s ago', 'Up next: the visitor, how long ago', 'evo-support' );
	/* translators: %s: how long, such as 5 min */
	_x( 'You answered %s ago', 'Up next: the member looking wrote last, how long ago', 'evo-support' );
	/* translators: 1: the first name of a team member, 2: how long, such as 5 min */
	_x( '%1$s answered %2$s ago', 'Up next: the member who wrote last, how long ago', 'evo-support' );
	/* translators: %d: how many photos */
	_n( '%d photo', '%d photos', 1, 'evo-support' );
	__( 'Just arrived', 'evo-support' );
	/* translators: %d: how many minutes */
	_x( '%d min on the site', 'How long a visitor has been on the site, in minutes', 'evo-support' );
	_x( 'Tab active', 'A visitor with a page of the site in sight and in focus', 'evo-support' );
	/* translators: %s: how long, in minutes and seconds, such as 4:05 */
	_x( 'Tab hidden for %s', 'A visitor with every page of the site out of sight: a time, minutes and seconds', 'evo-support' );
	/* translators: %s: how long, in minutes and seconds, such as 4:05 */
	_x( 'Tab in sight, another window in focus for %s', 'A time, minutes and seconds', 'evo-support' );
	/* translators: %d: how many seconds */
	_x( '%d s ago', 'A page left, seconds ago', 'evo-support' );
	/* translators: %d: how many minutes */
	_x( '%d min ago', 'A page left, minutes ago', 'evo-support' );
	_x( 'Opened the chat', 'A line of a visit: the visitor opened the chat', 'evo-support' );
	_x( 'Started a chat', 'A line of a visit: the visitor wrote their first message', 'evo-support' );
	_x( 'A search engine', 'Where a visitor came from', 'evo-support' );
	/* translators: %s: where the visitor came from, such as a search engine */
	_x( 'Came from %s', 'Where a visitor came from', 'evo-support' );
	__( 'In a chat', 'evo-support' );
	__( 'Closed the invitation', 'evo-support' );
	__( 'Invited by a rule', 'evo-support' );
	__( 'Invited', 'evo-support' );
	__( 'First visit', 'evo-support' );
	__( 'Second visit', 'evo-support' );
	/* translators: %d: which visit of the visitor this is */
	_x( 'Visit %d', 'Which visit of a visitor this is', 'evo-support' );
	/* translators: 1: which visit this is (Visit 12), 2: how many orders the visitor placed */
	_n( '%1$s, %2$d order', '%1$s, %2$d orders', 1, 'evo-support' );
	__( 'Guest, first visit', 'evo-support' );
	__( 'Guest, second visit', 'evo-support' );
	/* translators: %d: which visit of the visitor this is */
	_x( 'Guest, visit %d', 'How many times a visitor came', 'evo-support' );
	/* translators: 1: how many pages, 2: where the visitor came from */
	_n( '%1$s page · %2$s', '%1$s pages · %2$s', 1, 'evo-support' );
	/* translators: %d: how many visitors */
	_n( '%d on the site', '%d on the site', 1, 'evo-support' );
	_x( 'Visitors', 'The line over the visitors on the site and those who left, in the inbox', 'evo-support' );
	__( 'Invited, waiting', 'evo-support' );
	/* translators: %s: what is in the cart, as the store words it */
	_x( 'Cart %s', 'What is in the cart now', 'evo-support' );
	__( 'Invite', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Open the chat with %s', 'The visitor', 'evo-support' );
	/* translators: %s: the title or the address of a page */
	_x( 'Last on %s', 'The page a visitor who left was on last', 'evo-support' );
	__( 'Earlier visitors', 'evo-support' );
	__( 'You took the invitation back', 'evo-support' );
	/* translators: 1: the name of an invitation rule, 2: its words */
	_x( 'The rule “%1$s” invited them, from the assistant: “%2$s”', 'An invitation in the inbox: the rule, its words', 'evo-support' );
	/* translators: 1: the name of an invitation rule, 2: the name of a team member, 3: its words */
	_x( 'The rule “%1$s” invited them, from %2$s: “%3$s”', 'An invitation in the inbox: the rule, a team member, its words', 'evo-support' );
	/* translators: 1: the first name of the visitor, 2: the words of the invitation */
	_x( 'You invited %1$s: “%2$s”', 'An invitation in the inbox: the visitor, its words', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the first name of the visitor, 3: the words of the invitation */
	_x( '%1$s invited %2$s: “%3$s”', 'An invitation in the inbox: a team member, the visitor, its words', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( 'Shown on the page of %s', 'An invitation in the inbox: the visitor', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( '%s closed the invitation', 'An invitation in the inbox: the visitor', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( '%s answered. The assistant is answering, and the chat is in Chats', 'An invitation in the inbox: the visitor', 'evo-support' );
	/* translators: %s: the first name of the visitor */
	_x( '%s answered. The chat is with you', 'An invitation in the inbox: the visitor', 'evo-support' );
	/* translators: 1: the first name of the visitor, 2: the name of a team member */
	_x( '%1$s answered. The chat is with %2$s', 'An invitation in the inbox: the visitor, a team member', 'evo-support' );
	_x( 'Now', 'The page a visitor is on now', 'evo-support' );
	__( 'This visit is no longer kept.', 'evo-support' );
	__( 'Loading the pages', 'evo-support' );
	/* translators: %d: how many pages */
	_n( '%d page before not kept', '%d pages before not kept', 1, 'evo-support' );
	__( 'Visitor', 'evo-support' );
	__( 'Choose someone on the site to see their visit.', 'evo-support' );
	/* translators: %s: when, such as 4 min or Yesterday */
	_x( 'Left the site, %s', 'When a visitor left: a time, 4 min or Yesterday', 'evo-support' );
	__( 'Invitation shown, waiting', 'evo-support' );
	__( 'Take it back', 'evo-support' );
	/* translators: %s: the name of an invitation rule */
	_x( 'Invited by the rule “%s”, waiting', 'An invitation: the rule', 'evo-support' );
	__( 'Open the chat', 'evo-support' );
	_x( 'Last page', 'The page a visitor who left was on last', 'evo-support' );
	/* translators: %s: how long, in minutes and seconds, such as 4:05 */
	_x( 'On this page for %s', 'A time, minutes and seconds', 'evo-support' );
	__( 'Not a person', 'evo-support' );
	__( 'Hide this bot from Visitors?', 'evo-support' );
	__( 'Hide from Visitors', 'evo-support' );
	__( 'Every visitor whose user agent has these words is left out of Visitors, now and later. A chat they start still reaches the team.', 'evo-support' );
	__( 'Words of the user agent', 'evo-support' );
	__( 'Keep only the part that names the bot, so people with the same browser stay. Settings, Visitors lists them all.', 'evo-support' );
	_x( 'About', 'The details of a visitor, in their visit', 'evo-support' );
	__( 'Not known', 'evo-support' );
	__( 'Location', 'evo-support' );
	__( 'IP address', 'evo-support' );
	__( 'Look it up on ipinfo.io', 'evo-support' );
	__( 'Device', 'evo-support' );
	__( 'Language', 'evo-support' );
	__( 'Came from', 'evo-support' );
	__( 'Visits', 'evo-support' );
	__( 'Connect Claude, ChatGPT, Claude Code, Cursor or another AI app to work your chats with you. It signs in as you, and may do only what you may do and what you allow it.', 'evo-support' );
	/* translators: 1: the model of a phone, 2: the name of the site */
	_x( '%1$s is signed in to %2$s', 'A phone, the site', 'evo-support' );
	__( 'The app on your phone', 'evo-support' );
	/* translators: %s: the name of the site */
	_x( 'Chats of %s with push, calls that ring and a badge, on your iPhone or Android phone.', 'The site', 'evo-support' );
	__( 'The code for the app', 'evo-support' );
	_x( 'Scan it with WordPlus on your phone', 'WordPlus: the name of the app for phones', 'evo-support' );
	/* translators: 1: the name of the site, 2: the name of the team member */
	_x( 'It adds %1$s and signs you in as %2$s, without your password. The code works once, for 2 minutes.', 'The site, the member', 'evo-support' );
	/* translators: %s: a time, such as 1:42 */
	_x( 'A new code in %s', 'A time, as 1:42', 'evo-support' );
	__( 'The code ran out', 'evo-support' );
	__( 'Show a new code', 'evo-support' );
	__( 'No app yet? The camera of the phone opens its store page from this code too.', 'evo-support' );
	__( 'A phone', 'evo-support' );
	_x( 'WordPlus', 'The name of the app for phones, on a phone among the devices', 'evo-support' );
	__( 'Sign out', 'evo-support' );
	__( 'In Safari, choose File, then Add to Dock.', 'evo-support' );
	/* translators: %s: the name of an identity */
	_x( '%s is removed', 'An identity', 'evo-support' );
	__( 'Names you reply as', 'evo-support' );
	__( 'Visitors read the name your reply goes as. Your own from above, unless a website or department gives another, and in the reply box you pick any of these.', 'evo-support' );
	__( 'Edit', 'evo-support' );
	__( 'Remove', 'evo-support' );
	__( 'You reply as yourself everywhere. Add a name of your own for a website where you want to be known by another.', 'evo-support' );
	__( 'The names of the team are made in', 'evo-support' );
	__( 'Settings, Identities', 'evo-support' );
	__( 'The names of the team are made by an administrator.', 'evo-support' );
	/* translators: %s: the name of an identity */
	_x( 'Remove %s?', 'An identity', 'evo-support' );
	__( 'Replies already sent keep this name and photo. New ones go as the default where the chat is, or as you.', 'evo-support' );
	__( 'This browser does not show notifications', 'evo-support' );
	__( 'Allowed in this browser', 'evo-support' );
	__( 'Blocked in this browser. Allow them in its site settings.', 'evo-support' );
	__( 'This browser asks when you open the inbox', 'evo-support' );
	__( 'Your profile is saved', 'evo-support' );
	__( 'This browser gets push now', 'evo-support' );
	/* translators: %s: the name of a device */
	_x( '%s no longer gets push', 'A device', 'evo-support' );
	__( 'Your uploaded photo', 'evo-support' );
	__( 'Your WordPress profile picture', 'evo-support' );
	/* translators: %s: the first name of the team member */
	_x( 'These are yours alone, %s.', 'Your profile: the member', 'evo-support' );
	__( 'The defaults for the whole team are in', 'evo-support' );
	__( 'Settings', 'evo-support' );
	__( ', set by an administrator, and each member of the team may change their own here.', 'evo-support' );
	__( 'The defaults for the whole team are in Settings, set by an administrator, and each member of the team may change their own here.', 'evo-support' );
	__( 'How visitors see you', 'evo-support' );
	__( 'Beside your messages in the chat, on your invitations, and in the emails visitors get from you.', 'evo-support' );
	__( 'Name shown', 'evo-support' );
	__( 'Your first name is enough.', 'evo-support' );
	__( 'From your WordPress profile', 'evo-support' );
	__( 'The picture of your account, as WordPress shows it', 'evo-support' );
	__( 'Upload a photo', 'evo-support' );
	__( 'For the chat only', 'evo-support' );
	__( 'From your WordPress profile. Uploading a photo for the chat needs the right to upload files on this site.', 'evo-support' );
	__( 'A square picture, at least 96 by 96 pixels.', 'evo-support' );
	__( 'A few words under your name. Leave it empty for none.', 'evo-support' );
	__( 'Preview', 'evo-support' );
	__( 'As a visitor sees you, in your colours from Settings.', 'evo-support' );
	__( 'Chat preview', 'evo-support' );
	/* translators: 1: the name of the team member, 2: their title */
	_x( '%1$s, %2$s · online now', 'A chat header: the member and their title', 'evo-support' );
	/* translators: %s: the name of the team member */
	_x( '%s · online now', 'A chat header: the member', 'evo-support' );
	__( 'Hi! How can I help you today?', 'evo-support' );
	/* translators: %s: the sender, such as Anna at Example Store */
	_x( 'The same name and photo show on invitations, and as the sender of emails to visitors: “%s”.', 'Your profile: the sender of emails', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the site */
	_x( '%1$s at %2$s', 'The sender of an email: the member at the site', 'evo-support' );
	__( 'Your email address is never shown to visitors.', 'evo-support' );
	__( 'Your notifications', 'evo-support' );
	__( 'How you hear about chats, on every device you sign in on.', 'evo-support' );
	__( 'A new chat or message plays a sound while the inbox is open.', 'evo-support' );
	__( 'Browser notifications', 'evo-support' );
	__( 'While the inbox is open in a tab you are not looking at.', 'evo-support' );
	__( 'Count in the tab title', 'evo-support' );
	__( 'Chats waiting for the team, as “(2) Inbox”.', 'evo-support' );
	__( 'Email me when a chat comes while nobody is online', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'To %s, the email of your WordPress account.', 'Your profile: the member email', 'evo-support' );
	__( 'Off for the whole team in Settings.', 'evo-support' );
	__( 'Email me when a chat assigned to me gets a reply by email', 'evo-support' );
	__( 'The reply is in the inbox too, in the same chat.', 'evo-support' );
	__( 'Email me about new tickets', 'evo-support' );
	__( 'While nobody is online and nobody has the ticket.', 'evo-support' );
	__( 'Email me when a ticket is given to me', 'evo-support' );
	__( 'By a form, the site or someone of the team.', 'evo-support' );
	__( 'Email me when a ticket of mine is overdue', 'evo-support' );
	__( 'Once, as its time to answer by passes.', 'evo-support' );
	/* translators: %s: the name of a device */
	_x( 'Remove %s', 'A device for push', 'evo-support' );
	__( 'When you are online', 'evo-support' );
	__( 'You start', 'evo-support' );
	__( 'The switch at the top of the inbox changes it any time.', 'evo-support' );
	__( 'Visitors see you are here as soon as the inbox opens', 'evo-support' );
	__( 'You turn online yourself, with the switch in the inbox', 'evo-support' );
	__( 'Away when nobody is at the inbox', 'evo-support' );
	__( 'An inbox left open with no key pressed and no pointer moved turns you away for visitors, who are told the team is away. You are online again as you come back, and new chats still reach you.', 'evo-support' );
	__( 'After 2 minutes', 'evo-support' );
	__( 'After 5 minutes', 'evo-support' );
	__( 'After 10 minutes', 'evo-support' );
	__( 'After 15 minutes', 'evo-support' );
	__( 'After 30 minutes', 'evo-support' );
	__( 'Never', 'evo-support' );
	__( 'Watch the whole computer', 'evo-support' );
	__( 'Without it only the inbox is watched, so working in another window counts as being away. With it you stay online while you use the computer, and a locked screen turns you away at once.', 'evo-support' );
	__( 'Allow in this browser', 'evo-support' );
	__( 'Stay online on your phone', 'evo-support' );
	__( 'Comes with the app on your phone. Without it, you turn away two minutes after the inbox closes.', 'evo-support' );
	__( 'While you are Online, visitors see you online with your phone locked, as the app reaches you with push and rings for calls. The inbox can stay closed.', 'evo-support' );
	__( 'Off: you turn away two minutes after the inbox closes, as without the app.', 'evo-support' );
	__( 'In the inbox', 'evo-support' );
	__( 'J and K move between chats, R replies, N writes a note, E closes, and ? shows them all, while no field has the cursor.', 'evo-support' );
	__( 'Off: single letters do nothing in the inbox. Enter still sends.', 'evo-support' );
	__( 'This site opens in your browser: sign in if it asks, choose what the agent may do and choose Allow.', 'evo-support' );
	__( 'The address', 'evo-support' );
	__( 'Claude', 'evo-support' );
	__( 'On the web, the desktop app and phones', 'evo-support' );
	__( 'Open Customize, then Connectors, in Claude on the web or in Claude Desktop.', 'evo-support' );
	__( 'Open Claude connectors', 'evo-support' );
	__( 'Choose Add, then Add custom connector. Give it a name, paste the address and choose Continue.', 'evo-support' );
	__( 'Leave it to sign in and keep the OAuth client Claude recommends, then choose Add.', 'evo-support' );
	__( 'Choose Connect.', 'evo-support' );
	__( 'In a chat, choose + at the lower left, then Connectors, and turn it on.', 'evo-support' );
	__( 'The Free plan takes one custom connector. On Team and Enterprise an owner adds it in Organization settings, Connectors, and each member then connects.', 'evo-support' );
	__( 'ChatGPT', 'evo-support' );
	__( 'On the web', 'evo-support' );
	__( 'Open Plugins in ChatGPT on the web.', 'evo-support' );
	__( 'Open ChatGPT plugins', 'evo-support' );
	__( 'Choose +, then Add custom MCP server. Give it a name and paste the address under Connection.', 'evo-support' );
	__( 'Choose OAuth to sign in, tick I understand and want to continue, and choose Create as a plugin.', 'evo-support' );
	__( 'Install it.', 'evo-support' );
	__( 'In a chat, type @ and pick it.', 'evo-support' );
	__( 'Every tool works on ChatGPT Business, Enterprise and Edu, where admins and owners add it. Pro reads only.', 'evo-support' );
	__( 'Claude Code', 'evo-support' );
	__( 'In the terminal and the editors', 'evo-support' );
	__( 'Run this line in a terminal. With --scope user every project of yours has it.', 'evo-support' );
	__( 'The line for Claude Code', 'evo-support' );
	__( 'Sign in with this line, or type /mcp in Claude Code, choose evo-support and sign in there.', 'evo-support' );
	__( 'The line to sign in', 'evo-support' );
	__( 'Run this line in a terminal. It sends the key in the header X-WordPlus-Support-Key.', 'evo-support' );
	__( 'Codex CLI', 'evo-support' );
	__( 'In the terminal', 'evo-support' );
	__( 'Run this line in a terminal.', 'evo-support' );
	__( 'The line for Codex', 'evo-support' );
	__( 'Sign in with this line.', 'evo-support' );
	/* translators: %s: the name of an environment variable, EVO_SUPPORT_KEY */
	__( 'Run this line. Codex then sends the key it finds in %s as a Bearer token.', 'evo-support' );
	__( 'Set the key where Codex runs, as this line does.', 'evo-support' );
	__( 'The key for Codex', 'evo-support' );
	__( 'Gemini CLI', 'evo-support' );
	__( 'The line for Gemini CLI', 'evo-support' );
	__( 'Start Gemini CLI and sign in with this command. It needs a browser on the same computer.', 'evo-support' );
	__( 'The command to sign in', 'evo-support' );
	__( 'Run this line in a terminal. It sends the key as a Bearer token.', 'evo-support' );
	__( 'Cursor', 'evo-support' );
	__( 'Code editor', 'evo-support' );
	__( 'Open ~/.cursor/mcp.json, or .cursor/mcp.json in a project, and add this server inside mcpServers.', 'evo-support' );
	__( 'The server for Cursor', 'evo-support' );
	__( 'Open the MCP servers in Cursor Settings and sign in to evo-support when it asks.', 'evo-support' );
	__( 'Add this server inside mcpServers of mcp.json. It sends the key as a Bearer token.', 'evo-support' );
	__( 'VS Code', 'evo-support' );
	__( 'With GitHub Copilot', 'evo-support' );
	__( 'Open the Command Palette and run MCP: Add Server.', 'evo-support' );
	__( 'Choose HTTP, paste the address, name it evo-support and choose Global.', 'evo-support' );
	__( 'Choose Authenticate when it offers to.', 'evo-support' );
	__( 'Add this server inside mcpServers of ~/.copilot/mcp-config.json. It sends the key as a Bearer token.', 'evo-support' );
	__( 'The server for VS Code', 'evo-support' );
	__( 'Zed', 'evo-support' );
	__( 'Open Settings, then AI, then MCP Servers. Choose Add Server, then Add Remote Server.', 'evo-support' );
	__( 'Paste the address and name it evo-support.', 'evo-support' );
	__( 'Zed then asks you to sign in.', 'evo-support' );
	__( 'Add this server inside context_servers of the settings file of Zed. It sends the key as a Bearer token.', 'evo-support' );
	__( 'The server for Zed', 'evo-support' );
	__( 'Another app', 'evo-support' );
	__( 'Any app that connects to MCP servers', 'evo-support' );
	__( 'Add a remote MCP server by its address. The site speaks Streamable HTTP.', 'evo-support' );
	__( 'When the app signs in with OAuth, it opens this site.', 'evo-support' );
	__( 'Where the app takes a header in place of signing in, send the key as a Bearer token.', 'evo-support' );
	__( 'The header', 'evo-support' );
	__( 'An app that cannot send that header may send X-WordPlus-Support-Key with the key instead.', 'evo-support' );
	__( 'The other header', 'evo-support' );
	_x( 'Chat apps', 'AI agents: a group of apps', 'evo-support' );
	_x( 'Coding agents', 'AI agents: a group of apps', 'evo-support' );
	_x( 'Code editors', 'AI agents: a group of apps', 'evo-support' );
	_x( 'Other', 'AI agents: a group of apps', 'evo-support' );
	_x( 'No key needed', 'AI agents: an app that signs in on the site', 'evo-support' );
	__( 'Connect from', 'evo-support' );
	__( 'Pick the app you use. Its guide shows here, with the lines to copy.', 'evo-support' );
	__( 'Search the apps', 'evo-support' );
	__( 'No app by that name. Another app connects as the guide of Another app says.', 'evo-support' );
	/* translators: %s: the name of an AI app */
	_x( 'In %s', 'AI agents: the guide of an app', 'evo-support' );
	__( 'It signs in on this site, with no key.', 'evo-support' );
	__( 'It signs in on this site, as its own guide says. A key works too, below.', 'evo-support' );
	__( 'Chat apps reach this site from the internet, so they connect only to a site that is public.', 'evo-support' );
	/* translators: %s: the name of an AI app */
	_x( 'The guide of %s', 'AI agents: the page of an app on MCP', 'evo-support' );
	__( 'With a key instead', 'evo-support' );
	_x( 'Key', 'AI agents: the way with a key', 'evo-support' );
	/* translators: %s: the placeholder in the lines, YOUR_KEY */
	__( 'For a computer with no browser at hand, or a script. Choose Create a key above and put it in place of %s.', 'evo-support' );
	__( 'Custom', 'evo-support' );
	/* translators: %s: the name of an AI provider */
	_x( '%s is ready', 'An AI provider', 'evo-support' );
	/* translators: %s: the name of an AI provider */
	_x( '%s removed', 'An AI provider', 'evo-support' );
	/* translators: %s: the name of an AI provider */
	_x( 'Remove %s?', 'An AI provider', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s stops answering until it has a provider again.', 'An assistant', 'evo-support' );
	__( 'Its address and its key are deleted from this site.', 'evo-support' );
	/* translators: %s: the names of assistants */
	_x( '%s stop answering until it is set up again.', 'The assistants on an AI provider', 'evo-support' );
	__( 'No assistant uses it.', 'evo-support' );
	/* translators: %s: the last characters of an API key */
	_x( 'Ending in %s. Kept on this site, sealed, and never shown again. Leave it empty to keep it', 'An API key', 'evo-support' );
	__( 'Only if your server asks for one. Kept on this site, sealed, and never shown again', 'evo-support' );
	__( 'Kept on this site, sealed, and never shown again', 'evo-support' );
	__( 'For this assistant alone', 'evo-support' );
	/* translators: 1: the name of an AI provider, 2: the name of an assistant */
	_x( '%1$s for %2$s', 'An AI provider, an assistant', 'evo-support' );
	/* translators: %s: the name of an AI provider */
	_x( 'Set up %s', 'An AI provider', 'evo-support' );
	__( 'Check and save', 'evo-support' );
	/* translators: %s: the name of an AI provider */
	_x( '%s calls this API legacy beside its newer one. It works today.', 'An AI provider', 'evo-support' );
	__( 'How the team sees it, as Our gateway', 'evo-support' );
	__( 'Address of your resource', 'evo-support' );
	__( 'As https://your-resource.openai.azure.com, from the resource in the Azure portal', 'evo-support' );
	__( 'The address of its API, which ends in /v1 for most', 'evo-support' );
	__( 'Where it is', 'evo-support' );
	__( 'This address is on your own network', 'evo-support' );
	__( 'Tick it for localhost or an address inside your network. Local means a model the server of this site can reach, never the computer of a visitor', 'evo-support' );
	__( 'API key of the resource', 'evo-support' );
	__( 'API key', 'evo-support' );
	__( 'Deployments', 'evo-support' );
	__( 'Models', 'evo-support' );
	__( 'The name of each deployment, one a line. The first is checked now', 'evo-support' );
	__( 'The name of each model, one a line, as its account names it. The first is checked now', 'evo-support' );
	__( 'How it answers', 'evo-support' );
	__( 'Write answers as they come', 'evo-support' );
	__( 'When off, each answer shows once it is complete. For a server that does not stream', 'evo-support' );
	__( 'Its models read pictures', 'evo-support' );
	__( 'Tick it only where they do: the photos a visitor sends then go to them', 'evo-support' );
	__( 'Working, but this model cannot search your knowledge base', 'evo-support' );
	__( 'It answered the check without calling its tool. Name another model first, or check it again once its server takes tools.', 'evo-support' );
	__( 'Checked and working', 'evo-support' );
	/* translators: %s: how many models */
	_x( '%s models to choose from. Each is checked for the knowledge search when an assistant picks it, where the list does not say.', 'An AI provider', 'evo-support' );
	__( 'The first model called the tool of the check, so it can search your knowledge base.', 'evo-support' );
	__( 'Not working', 'evo-support' );
	__( 'The provider did not answer the check.', 'evo-support' );
	__( 'Its terms', 'evo-support' );
	__( 'Its privacy policy', 'evo-support' );
	__( 'This server is your own: what the assistant sends it stays where you run it', 'evo-support' );
	__( 'This model cannot search your knowledge base. Choose another one, or check it again.', 'evo-support' );
	__( 'It can search your knowledge base', 'evo-support' );
	__( 'This model cannot search your knowledge base', 'evo-support' );
	__( 'Check that it can search your knowledge base', 'evo-support' );
	__( 'Check it again', 'evo-support' );
	__( 'Check it', 'evo-support' );
	__( 'The assistant searches your knowledge with a tool, so a model is saved only once it calls one. The check asks it once.', 'evo-support' );
	__( 'This reply was written by {assistant}, the AI assistant of {website}, from our help articles. Reply to this email and a person from the team answers.', 'evo-support' );
	__( 'Let me bring in the team. A person replies here, or by email when you leave yours.', 'evo-support' );
	__( 'Identity', 'evo-support' );
	__( 'Where it answers', 'evo-support' );
	__( 'Knowledge', 'evo-support' );
	__( 'Tools', 'evo-support' );
	__( 'Behaviour', 'evo-support' );
	__( 'Model and limits', 'evo-support' );
	__( 'Emails and forms', 'evo-support' );
	__( 'Test chat', 'evo-support' );
	__( 'Usage', 'evo-support' );
	__( 'outside the hours of the department', 'evo-support' );
	__( 'at once', 'evo-support' );
	/* translators: %s: how many minutes */
	_n( 'after %s minute', 'after %s minutes', 1, 'evo-support' );
	/* translators: %s: a line of the list */
	_x( 'Remove %s', 'A line of a list', 'evo-support' );
	__( 'Choose a model', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s saved', 'An assistant', 'evo-support' );
	__( 'The knowledge bases of its departments', 'evo-support' );
	/* translators: 1: how many answers, 2: the name of a month */
	_n( '%1$s answer in %2$s', '%1$s answers in %2$s', 1, 'evo-support' );
	/* translators: %s: the last characters of an API key */
	_x( 'Ending %s', 'The key of a provider set up', 'evo-support' );
	__( 'No key needed', 'evo-support' );
	/* translators: %s: the names of other assistants */
	_x( 'also %s', 'The other assistants on a provider set up', 'evo-support' );
	__( 'A provider of its own', 'evo-support' );
	__( 'A key of its own', 'evo-support' );
	__( 'For this assistant alone, any provider, with nothing set up on Providers', 'evo-support' );
	__( 'For this assistant alone, of OpenAI, Anthropic or Gemini', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( 'A provider for %s', 'An assistant', 'evo-support' );
	__( 'For this assistant alone, with the key of your account. Nothing is set up on Providers. You pay them for each answer.', 'evo-support' );
	/* translators: %s: the address or the name of an AI provider */
	_x( 'Checked and working · %s', 'An assistant: its own AI provider, its address', 'evo-support' );
	__( 'Not working yet', 'evo-support' );
	__( 'Not set up yet', 'evo-support' );
	/* translators: 1: the name of an assistant, 2: the name of a provider of AI models */
	_x( 'The API key of %1$s on %2$s', 'An assistant, a provider', 'evo-support' );
	__( 'Kept on this site under this assistant alone, and never shown again. It is checked with the provider now.', 'evo-support' );
	__( 'Saved and working', 'evo-support' );
	__( 'Key saved', 'evo-support' );
	__( 'All assistants', 'evo-support' );
	__( 'Paused', 'evo-support' );
	__( 'Sections of the assistant', 'evo-support' );
	__( 'How visitors meet it.', 'evo-support' );
	__( 'Name and photo', 'evo-support' );
	__( 'Over its messages, with the AI mark beside it.', 'evo-support' );
	__( 'A photo of the assistant', 'evo-support' );
	__( 'Greeting', 'evo-support' );
	__( 'Its first words in a chat, where the department has no welcome of its own.', 'evo-support' );
	/* translators: %s: the names of departments */
	_n( '%s has one, which comes first.', '%s have one each, which come first.', 1, 'evo-support' );
	/* translators: %s: the name of the assistant */
	_x( 'Hi {first name}, I am %s. Ask me anything, and I bring in the team when you need a person.', 'The greeting of an assistant', 'evo-support' );
	__( 'Length of answers', 'evo-support' );
	__( 'One to three sentences, as chats are read on phones', 'evo-support' );
	__( 'Standard', 'evo-support' );
	__( 'A short paragraph', 'evo-support' );
	__( 'Steps when they help, such as for a repair', 'evo-support' );
	__( 'Languages', 'evo-support' );
	__( 'The language the visitor writes in', 'evo-support' );
	__( 'Any of them', 'evo-support' );
	__( 'Only these', 'evo-support' );
	__( 'Others get an answer in the first of the list', 'evo-support' );
	__( 'Its languages', 'evo-support' );
	__( 'A language, such as German', 'evo-support' );
	__( 'Instructions', 'evo-support' );
	__( 'What it adds to the choices above.', 'evo-support' );
	__( 'For example: never promise a day of delivery, and for a kettle under guarantee ask for the order number first.', 'evo-support' );
	_x( 'Put in', 'The instructions of an assistant: the parts filled in from the chat', 'evo-support' );
	__( 'Evo Support adds its own rules after these: answer from your knowledge alone, never guess, name the sources, and hand over as set below.', 'evo-support' );
	__( 'It answers first in the departments checked. A department has one assistant, so checking one moves it here.', 'evo-support' );
	__( 'Team: everyone', 'evo-support' );
	/* translators: %s: the first names of the team members */
	_x( 'Team: %s', 'A department: its members', 'evo-support' );
	__( 'nobody yet', 'evo-support' );
	/* translators: %s: office hours, such as Monday to Friday 9:00 to 17:00 */
	_x( 'Its own hours, %s', 'A department: its office hours', 'evo-support' );
	__( 'Its hours: those of the site', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s answers here now. It stops when you save', 'An assistant', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s answers here', 'An assistant', 'evo-support' );
	/* translators: %s: the names of websites */
	_x( 'On %s', 'A department: the websites that offer it', 'evo-support' );
	__( 'Offered on no website yet', 'evo-support' );
	__( 'The site has no department yet.', 'evo-support' );
	__( 'Unchecked, it answers nowhere and its chats go straight to the team.', 'evo-support' );
	__( 'Photos and files', 'evo-support' );
	/* translators: %s: the name of an AI model */
	_x( 'It reads the photos and PDF files a visitor sends, as %s reads pictures. When off, it only knows a file was sent.', 'A model of an assistant', 'evo-support' );
	/* translators: %s: the name of an AI model */
	_x( '%s reads no pictures, so it only knows a file was sent. Pick a model that reads them to turn this on.', 'A model of an assistant', 'evo-support' );
	__( 'Its model', 'evo-support' );
	__( 'Moving chats', 'evo-support' );
	__( 'To another department of the website when the question belongs there, at most twice a chat. Its assistant or its members take the chat from there.', 'evo-support' );
	__( 'When it answers, when it hands over, what it never answers, and what the visitor reads when it cannot.', 'evo-support' );
	__( 'When it answers', 'evo-support' );
	__( 'First in every chat', 'evo-support' );
	__( 'The team takes over when it hands the chat to them', 'evo-support' );
	__( 'Only while the team of the department is away', 'evo-support' );
	__( 'A member online gets the chat at once', 'evo-support' );
	__( 'When the team does not reply in time', 'evo-support' );
	__( 'Visitors talk to a person first. It answers while nobody is online, or when nobody replied in the minutes below, says so, and asks for an email', 'evo-support' );
	__( 'Minutes to wait for the team', 'evo-support' );
	__( 'To the team when', 'evo-support' );
	__( 'The team of the department the chat is in.', 'evo-support' );
	__( 'The visitor asks for a person', 'evo-support' );
	__( 'It finds no answer in its knowledge', 'evo-support' );
	__( 'The visitor is upset', 'evo-support' );
	__( 'Angry, or asking the same again', 'evo-support' );
	/* translators: %s: how many times */
	_n( 'It has answered %s time in one chat', 'It has answered %s times in one chat', 1, 'evo-support' );
	__( 'Answers in one chat before the team', 'evo-support' );
	__( 'Never answers about', 'evo-support' );
	__( 'The chat goes to the team at once, with the topic in the note.', 'evo-support' );
	__( 'Add a topic', 'evo-support' );
	__( 'A topic, such as refunds over 100 dollars', 'evo-support' );
	__( 'Sensitive', 'evo-support' );
	__( 'Straight to the team, with a note.', 'evo-support' );
	__( 'Health or an injury from a product', 'evo-support' );
	__( 'A legal threat or a claim', 'evo-support' );
	__( 'A payment dispute', 'evo-support' );
	__( 'A request to see or delete personal data', 'evo-support' );
	__( 'When it cannot answer', 'evo-support' );
	__( 'What the visitor reads when it hands over or fails.', 'evo-support' );
	__( 'While the team is away', 'evo-support' );
	__( 'Set for the whole site in Team.', 'evo-support' );
	__( 'A message for the team, with their email', 'evo-support' );
	__( 'The assistant, then a message for the team', 'evo-support' );
	__( 'Change in Team', 'evo-support' );
	__( 'Your own account with the provider. It is asked from this site, and nothing goes through WordPlus Cloud.', 'evo-support' );
	__( 'Pick its provider', 'evo-support' );
	__( 'Give it a provider of its own', 'evo-support' );
	__( 'Give it a key of its own', 'evo-support' );
	__( 'Set up one to share', 'evo-support' );
	__( 'OpenAI, Anthropic, Gemini or any of the others, with the key of your account, for this assistant alone. Or set one up on Providers for every assistant to share. Then pick its model here.', 'evo-support' );
	__( 'Pick OpenAI, Anthropic, Gemini or any of the others, with the key of your account. Then pick its model here.', 'evo-support' );
	__( 'Provider', 'evo-support' );
	__( 'Set up on Providers.', 'evo-support' );
	__( 'Set up another', 'evo-support' );
	__( 'Nothing is set up on Providers.', 'evo-support' );
	__( 'The provider it was on is not set up any more. Pick another.', 'evo-support' );
	__( 'Its provider', 'evo-support' );
	__( 'Any of them. Nothing needs to be set up on Providers.', 'evo-support' );
	__( 'Any of OpenAI, Anthropic and Gemini.', 'evo-support' );
	__( 'Its key', 'evo-support' );
	__( 'Its address and key', 'evo-support' );
	__( 'Kept under this assistant alone, sealed, and checked with the provider as it is saved.', 'evo-support' );
	__( 'Kept under this assistant alone, sealed.', 'evo-support' );
	__( 'Model', 'evo-support' );
	__( 'The models of your account, from the provider.', 'evo-support' );
	__( 'The site did not answer.', 'evo-support' );
	__( 'Reading the models of your account', 'evo-support' );
	__( 'No models to pick from yet', 'evo-support' );
	__( 'Its answers are counted as not priced, never as free, until new prices come or you set its price here.', 'evo-support' );
	__( 'Add the API key', 'evo-support' );
	__( 'Set it up on Providers', 'evo-support' );
	__( 'Not in the catalogue yet, so it is not known to search your knowledge. Try it in the test chat first.', 'evo-support' );
	__( 'Spend in a month', 'evo-support' );
	__( 'Past it, its chats go to the team and administrators are told. It answers again on the 1st.', 'evo-support' );
	__( 'Reached. Its chats go to the team until the 1st.', 'evo-support' );
	__( 'Fixed limits', 'evo-support' );
	__( '30 answers a day in one chat, 60 to one visitor. Past them the chat goes to the team.', 'evo-support' );
	__( 'Prices', 'evo-support' );
	__( 'From the WordPlus SDK, for every WordPlus plugin on this site. Asked for when you click Check for new prices.', 'evo-support' );
	__( 'Each support address and form picks the assistant that sends its fast reply.', 'evo-support' );
	__( 'Where it answers by email', 'evo-support' );
	__( 'Set on the page of each address and form.', 'evo-support' );
	/* translators: 1: the name of a form, 2: when */
	_x( 'The form %1$s, %2$s', 'A fast reply: a form, when', 'evo-support' );
	/* translators: 1: a support address, 2: when */
	_x( '%1$s, %2$s', 'A fast reply: an address, when', 'evo-support' );
	__( 'No address or form picks it yet.', 'evo-support' );
	__( 'Forms', 'evo-support' );
	__( 'Say it was written by AI', 'evo-support' );
	__( 'The AI Act of the EU asks that people are told they deal with an AI. On by default.', 'evo-support' );
	__( 'Where and in what words', 'evo-support' );
	__( '{assistant} and {website} are filled in.', 'evo-support' );
	__( 'Where', 'evo-support' );
	__( 'At the top', 'evo-support' );
	__( 'At the bottom', 'evo-support' );
	__( 'Pause or remove', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( 'Pause %s', 'An assistant', 'evo-support' );
	__( 'Its chats go straight to their team until you turn this off.', 'evo-support' );
	__( 'It answers no chat while it is paused.', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( 'Remove %s', 'An assistant', 'evo-support' );
	__( 'Its departments go straight to their members until they pick another assistant. Its past answers keep its name and photo.', 'evo-support' );
	__( 'Its past answers keep its name and photo.', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( 'Remove %s?', 'An assistant', 'evo-support' );
	__( 'Its settings and the key of its own go. Its past answers keep its name and photo.', 'evo-support' );
	__( 'Remove the assistant', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s removed', 'An assistant', 'evo-support' );
	__( 'What it answers from: the knowledge bases of each of its departments. With more than one, it picks by the question.', 'evo-support' );
	__( 'Answers from', 'evo-support' );
	__( 'It answers in no department yet, so it reads no knowledge base.', 'evo-support' );
	__( 'No knowledge base yet', 'evo-support' );
	__( 'Change on the department', 'evo-support' );
	__( 'From platform.openai.com, API keys.', 'evo-support' );
	__( 'From platform.claude.com, API keys.', 'evo-support' );
	__( 'From aistudio.google.com, Get API key.', 'evo-support' );
	/* translators: %s: the last characters of an API key */
	_x( 'Key ending %s', 'A provider set up', 'evo-support' );
	/* translators: %s: the names of assistants */
	_x( 'Used by %s', 'The assistants on a provider set up', 'evo-support' );
	__( 'Used by no assistant', 'evo-support' );
	__( 'The provider did not take this key.', 'evo-support' );
	/* translators: %s: the name of a provider set up */
	_x( 'Remove %s?', 'A provider set up', 'evo-support' );
	/* translators: %s: the names of assistants */
	_x( '%s stop answering until they pick another provider.', 'The assistants on a provider set up', 'evo-support' );
	/* translators: %s: the name of a provider set up */
	_x( '%s removed', 'A provider set up', 'evo-support' );
	__( 'Set up providers', 'evo-support' );
	__( 'Kept on this site, sealed. Nothing goes through WordPlus Cloud.', 'evo-support' );
	__( 'No provider set up yet', 'evo-support' );
	__( 'Pick one under All providers, with the key of your account. Every assistant then picks it and any model of the account.', 'evo-support' );
	__( 'Working', 'evo-support' );
	/* translators: 1: a cost in US dollars, 2: the name of a month */
	_x( '%1$s in %2$s', 'The cost of a provider set up, a month', 'evo-support' );
	__( 'Replace', 'evo-support' );
	__( 'All providers', 'evo-support' );
	__( 'Pick one to set it up with the key of your account. One already set up may be set up again for a second account.', 'evo-support' );
	/* translators: %s: how many accounts */
	_n( 'Set up, %s account', 'Set up, %s accounts', 1, 'evo-support' );
	__( 'Set up', 'evo-support' );
	__( 'GPT models', 'evo-support' );
	__( 'Claude models', 'evo-support' );
	__( 'Google models', 'evo-support' );
	__( 'Many models, one key', 'evo-support' );
	__( 'That speaks the OpenAI API', 'evo-support' );
	__( 'Another service', 'evo-support' );
	/* translators: %s: the name of a provider set up */
	_x( '%s is set up and working', 'A provider set up', 'evo-support' );
	/* translators: %s: the name of a provider set up */
	_x( 'A new key for %s', 'A provider set up', 'evo-support' );
	/* translators: %s: the name of a provider of AI models */
	_x( 'Set up another account of %s', 'A provider', 'evo-support' );
	/* translators: %s: the name of a provider of AI models */
	_x( 'Set up %s', 'A provider', 'evo-support' );
	/* translators: %s: the names of assistants */
	_x( '%s use it.', 'The assistants on a provider set up', 'evo-support' );
	__( 'Only models that can search your knowledge are offered', 'evo-support' );
	__( 'Test key', 'evo-support' );
	/* translators: %s: the name of a provider of AI models */
	_x( 'API key of your %s account', 'A provider', 'evo-support' );
	/* translators: %s: the name of a provider of AI models */
	_x( 'Checked with %s now, then kept on this site, sealed.', 'A provider', 'evo-support' );
	__( 'To tell two accounts of one provider apart.', 'evo-support' );
	/* translators: %s: the name of a provider of AI models */
	_x( '%s, another account', 'A provider', 'evo-support' );
	__( 'The provider took this key', 'evo-support' );
	__( 'Save it to use it.', 'evo-support' );
	__( 'Set it up to use it.', 'evo-support' );
	__( 'The provider did not take this key', 'evo-support' );
	/* translators: %s: the name of a provider set up */
	_x( '%s saved', 'A provider set up', 'evo-support' );
	/* translators: %s: the name of a provider set up */
	_x( 'Rename %s', 'A provider set up', 'evo-support' );
	__( 'To tell two accounts of one provider apart. Empty, the name of the provider.', 'evo-support' );
	__( 'Set up a provider', 'evo-support' );
	__( 'Pick OpenAI, Anthropic, Gemini or any of the others, with the key of your account. You pay them for each answer.', 'evo-support' );
	__( 'This month, by provider', 'evo-support' );
	__( 'Counted from what each provider reports, in US dollars, as the providers bill.', 'evo-support' );
	/* translators: 1: a cost in US dollars, 2: the cost of one chat */
	_x( 'About %1$s on your accounts, %2$s a chat', 'The cost of every assistant this month', 'evo-support' );
	__( 'The cost of each provider this month', 'evo-support' );
	__( 'See their answers in the inbox', 'evo-support' );
	/* translators: 1: how much was spent, 2: the most it may spend, 3: the name of a month */
	_x( '%1$s of %2$s spent in %3$s', 'A spend cap: spent, the cap, the month', 'evo-support' );
	/* translators: 1: how much was spent, 2: the name of a month */
	_x( '%1$s spent in %2$s', 'A spend cap: spent, the month', 'evo-support' );
	__( 'Settings saved', 'evo-support' );
	__( 'Spend of all assistants', 'evo-support' );
	__( 'Past it, every chat goes to the team and administrators are told. The assistants answer again on the 1st.', 'evo-support' );
	__( 'In a month', 'evo-support' );
	__( 'Reached. Every chat goes to the team until the 1st.', 'evo-support' );
	__( 'No limit', 'evo-support' );
	_x( 'Up to', 'A spend cap, before its sum', 'evo-support' );
	__( 'The most in a month, in US dollars', 'evo-support' );
	__( 'US dollars', 'evo-support' );
	__( 'the visitor asks for a person', 'evo-support' );
	__( 'it finds no answer in its knowledge', 'evo-support' );
	__( 'the visitor is upset', 'evo-support' );
	/* translators: %s: the topic */
	_x( 'a topic it never answers about, %s', 'Why a chat goes to the team: the topic', 'evo-support' );
	__( 'a topic it never answers about', 'evo-support' );
	__( 'it hands the chat over', 'evo-support' );
	/* translators: 1: the name of a department, 2: why */
	_x( 'Would move the chat to %1$s: %2$s', 'A test of an assistant: a department, why', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'Would move the chat to %s', 'A test of an assistant: a department', 'evo-support' );
	/* translators: 1: the name of a department, 2: why */
	_x( 'Would hand to %1$s: %2$s', 'A test of an assistant: a department, why', 'evo-support' );
	/* translators: 1: the name of an AI model, 2: how many tokens in, 3: how many tokens out, 4: the cost, 5: the name of a month */
	_x( '%1$s · %2$s tokens in, %3$s out · %4$s, counted in %5$s as a test', 'A test of an assistant: its model, tokens, cost, month', 'evo-support' );
	__( 'not priced', 'evo-support' );
	/* translators: 1: the name of a website, 2: the name of a department */
	_x( '%1$s, %2$s', 'A test of an assistant: a website, a department', 'evo-support' );
	__( 'Can I return something I opened?', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( 'Ask as a visitor would. %s answers with its settings and your knowledge, and no visitor sees it. Lookups run for real, a tool that changes something never runs in a test.', 'An assistant', 'evo-support' );
	__( 'Ask as', 'evo-support' );
	__( 'The website and department of the chat, so its knowledge bases and moves are those of that chat.', 'evo-support' );
	__( 'The visitor', 'evo-support' );
	__( 'A guest', 'evo-support' );
	__( 'A signed-in customer', 'evo-support' );
	__( 'With your own account, so the orders lookup finds your orders.', 'evo-support' );
	__( 'The test chat', 'evo-support' );
	__( 'Its answers show here, each with what it answered from and what it would do next.', 'evo-support' );
	/* translators: 1: the name of a tool, 2: the name of an MCP server */
	_x( '%1$s, %2$s: would wait for the team, not run', 'A tool in a test: its name, its server', 'evo-support' );
	/* translators: 1: the name of a tool, 2: the name of an MCP server */
	_x( '%1$s on %2$s failed', 'A tool in a test', 'evo-support' );
	/* translators: 1: the name of a tool, 2: the name of an MCP server, 3: how long it took, such as 2 seconds */
	_x( 'Looked up %1$s on %2$s, %3$s', 'A tool in a test', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s is writing', 'An assistant in a test', 'evo-support' );
	__( 'A question', 'evo-support' );
	__( 'Ask another question', 'evo-support' );
	__( 'Ask', 'evo-support' );
	__( 'Start again', 'evo-support' );
	/* translators: 1: a cost in US dollars, 2: the name of a month */
	_x( 'Spent its %1$s of %2$s', 'An assistant past its spend cap: the cap, the month', 'evo-support' );
	__( 'Waits for a provider', 'evo-support' );
	__( 'Waits for its key', 'evo-support' );
	__( 'In no department yet', 'evo-support' );
	__( 'Answering', 'evo-support' );
	/* translators: %s: the name of a provider of AI models */
	_x( '%s, its own', 'A provider of an assistant alone', 'evo-support' );
	/* translators: %s: the name of a provider of AI models */
	_x( '%s, a key of its own', 'A provider', 'evo-support' );
	__( 'Answers nowhere yet. Pick where it answers on its page.', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'Answers every chat, in %s', 'An assistant: the one department of the site', 'evo-support' );
	_x( 'On', 'An assistant: the websites it answers on, after it', 'evo-support' );
	/* translators: %s: how many drafts */
	_n( '%s draft', '%s drafts', 1, 'evo-support' );
	/* translators: %s: how many replies */
	_n( '%s reply improved', '%s replies improved', 1, 'evo-support' );
	__( 'Nothing written', 'evo-support' );
	/* translators: %s: how many requests */
	_n( '%s gave nothing', '%s gave nothing', 1, 'evo-support' );
	/* translators: %s: a cost in US dollars */
	_x( 'about %s', 'What the use of AI of a team member cost', 'evo-support' );
	/* translators: %s: how many requests */
	_n( '%s on a model with no price', '%s on a model with no price', 1, 'evo-support' );
	__( 'AI in the inbox', 'evo-support' );
	__( 'What each member of your team asked the AI for in the reply area, and what it cost on your accounts, in US dollars.', 'evo-support' );
	__( 'Month', 'evo-support' );
	/* translators: %s: the name of a month */
	_x( 'Nobody of your team used AI in the reply area in %s.', 'A month', 'evo-support' );
	__( 'Your whole team', 'evo-support' );
	__( 'Add an assistant', 'evo-support' );
	__( 'AI assistants', 'evo-support' );
	__( 'Each answers first where you put it, from your knowledge, and hands the chat to your team when a person is needed.', 'evo-support' );
	__( 'No assistants yet', 'evo-support' );
	__( 'An assistant answers visitors first, on your own account with OpenAI, Anthropic, Gemini or another provider.', 'evo-support' );
	/* translators: %s: a day */
	_x( 'New prices from %s', 'A model of an assistant', 'evo-support' );
	/* translators: 1: a cost in US dollars, 2: the first day of next month */
	_x( 'about %1$s, chats go to the team until %2$s', 'An assistant past its spend cap: its cost, a day', 'evo-support' );
	__( 'Another assistant', 'evo-support' );
	__( 'For a department with a voice, a model or an account of its own, such as Wholesale', 'evo-support' );
	__( 'This month, all assistants', 'evo-support' );
	__( 'This month', 'evo-support' );
	__( 'Counted from what your providers report, in US dollars.', 'evo-support' );
	/* translators: 1: a cost in US dollars, 2: the cost of one chat */
	_x( 'About %1$s on your accounts, %2$s a chat.', 'The cost of every assistant this month', 'evo-support' );
	__( 'By provider', 'evo-support' );
	/* translators: 1: the name of an assistant, 2: the address of this site */
	_x( '%1$s answers every chat on %2$s.', 'An assistant, the site', 'evo-support' );
	/* translators: 1: the name of an assistant, 2: the names of its departments */
	_x( '%1$s answers in %2$s.', 'An assistant, its departments', 'evo-support' );
	/* translators: %s: how many chats */
	_n( '%s chat', '%s chats', 1, 'evo-support' );
	/* translators: 1: how many answers, such as 12 answers, 2: the name of a month, 3: how many chats, such as 5 chats */
	_x( '%1$s in %2$s, %3$s without the team.', 'An assistant: its answers this month', 'evo-support' );
	/* translators: 1: the name of an assistant, 2: the name of a provider set up */
	_x( '%1$s answers on %2$s now', 'An assistant, a provider set up', 'evo-support' );
	__( 'Get it answering', 'evo-support' );
	__( 'Three steps, about a minute. Visitors meet it once the last is done.', 'evo-support' );
	__( 'Your own account with OpenAI, Anthropic, Gemini or another service, for this assistant alone or shared on Providers. You pay them for each answer.', 'evo-support' );
	__( 'Your own account with OpenAI, Anthropic, Gemini or another service. You pay them for each answer.', 'evo-support' );
	__( 'Pick its model', 'evo-support' );
	__( 'Picked from the models of your account once the provider is set up, the fast one first.', 'evo-support' );
	__( 'Pick where it answers', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'Every chat, in %s', 'Get it answering: the one department', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'Such as %s, where chats start', 'Get it answering: a department', 'evo-support' );
	__( 'A department of the site', 'evo-support' );
	__( 'With its name, its provider and where it answers.', 'evo-support' );
	/* translators: 1: the name of an assistant, 2: the names of its departments */
	_x( '%1$s added. It answers in %2$s now.', 'An assistant, its departments', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s added. Pick where it answers on its page.', 'An assistant', 'evo-support' );
	/* translators: %s: the names of departments */
	_x( 'It answers in %s once added', 'Add an assistant: its departments', 'evo-support' );
	__( 'It answers nowhere until you pick where on its page', 'evo-support' );
	__( 'Add the assistant', 'evo-support' );
	__( 'Visitors see it over its messages, with the AI mark beside it.', 'evo-support' );
	__( 'Wholesale desk', 'evo-support' );
	__( 'Start from', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( 'A copy of %s', 'An assistant', 'evo-support' );
	__( 'Its instructions, tone, tools and hand over', 'evo-support' );
	__( 'A blank assistant', 'evo-support' );
	__( 'The rules of Evo Support alone', 'evo-support' );
	__( 'From your providers set up.', 'evo-support' );
	__( 'No provider set up yet. It waits for one, set up here or on Providers.', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s answers here now. It stops when you add this one', 'An assistant', 'evo-support' );
	__( 'No assistant here yet', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s sends its fast reply now', 'An assistant', 'evo-support' );
	__( 'No fast reply by AI here now', 'evo-support' );
	__( 'A fast reply by AI', 'evo-support' );
	__( 'It answers each sending first, by email, from its knowledge, with the copy of what was sent under it. The ticket stays open for the team.', 'evo-support' );
	__( 'It answers new emails first, from its knowledge, in place of We got your email. The ticket stays open for the team.', 'evo-support' );
	__( 'Its setting could not be read. Open this page again.', 'evo-support' );
	__( 'Reading the fast reply', 'evo-support' );
	__( 'No fast reply', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s, not answering yet', 'An assistant that waits for its provider or is paused', 'evo-support' );
	__( 'At once', 'evo-support' );
	__( 'Only outside the hours of the department', 'evo-support' );
	__( 'A member who replies or takes the ticket first stops it.', 'evo-support' );
	__( 'It takes the place of We got your email, with the request number and when the team answers.', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s is not answering yet, so the copy goes as before.', 'An assistant', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s is not answering yet, so We got your email goes as before.', 'An assistant', 'evo-support' );
	__( 'Saved as you pick it.', 'evo-support' );
	__( 'Pages, posts or other content', 'evo-support' );
	__( 'Choose the pages, or the posts of a category', 'evo-support' );
	__( 'Drop a PDF, Word or text file', 'evo-support' );
	__( 'Pages of a website', 'evo-support' );
	__( 'Give the address of an llms.txt, a sitemap, a text file or one page', 'evo-support' );
	__( 'Search at a website', 'evo-support' );
	__( 'Say what answers the search', 'evo-support' );
	__( 'Questions with answers', 'evo-support' );
	__( 'Write a first question and its answer', 'evo-support' );
	__( 'Products', 'evo-support' );
	__( 'From WooCommerce', 'evo-support' );
	__( 'Articles written here', 'evo-support' );
	__( 'Written in the block editor', 'evo-support' );
	__( 'That knowledge base is gone', 'evo-support' );
	__( 'All knowledge bases', 'evo-support' );
	__( 'It was deleted, or the link is of another site', 'evo-support' );
	/* translators: %s: the name of a knowledge base */
	_x( '%s saved', 'A knowledge base', 'evo-support' );
	/* translators: %s: the name of a knowledge base */
	_x( 'Make %s private?', 'A knowledge base', 'evo-support' );
	/* translators: %s: the name of a knowledge base */
	_x( 'Take %s down?', 'A knowledge base', 'evo-support' );
	__( 'Make it private', 'evo-support' );
	__( 'Take it down', 'evo-support' );
	__( 'About it', 'evo-support' );
	__( 'Image', 'evo-support' );
	__( 'In its square, in the list of knowledge bases and here. Remove it for its colour', 'evo-support' );
	__( 'Its colour shows in its square until you choose an image', 'evo-support' );
	__( 'Choose an image', 'evo-support' );
	__( 'Choose another image', 'evo-support' );
	__( 'Remove the image', 'evo-support' );
	__( 'An image for the knowledge base', 'evo-support' );
	__( 'Colour', 'evo-support' );
	__( 'Its square while it has no image. Given in turn as a knowledge base is made', 'evo-support' );
	__( 'What it covers', 'evo-support' );
	__( 'The assistant reads this to pick the knowledge base for a question', 'evo-support' );
	__( 'What it is for', 'evo-support' );
	__( 'Public is for visitors too. Private is only for the assistants and the team', 'evo-support' );
	_x( 'Public', 'A knowledge base', 'evo-support' );
	_x( 'Private', 'A knowledge base', 'evo-support' );
	__( 'Where visitors see it', 'evo-support' );
	__( 'Only a public knowledge base has these', 'evo-support' );
	__( 'Help center on this site', 'evo-support' );
	/* translators: 1: the address of its page, 2: how many articles */
	_n( 'Its own page at %1$s, with its %2$d public article.', 'Its own page at %1$s, with its %2$d public articles.', 1, 'evo-support' );
	__( 'View it', 'evo-support' );
	__( 'A help center is its articles, and it has none. Add the source Articles written here for one', 'evo-support' );
	__( 'Help tab of the chat', 'evo-support' );
	/* translators: %s: the names of websites */
	_n( 'On %s, the website whose departments use it. Visitors search its articles and the public pages of its sources', 'On %s, the websites whose departments use it. Visitors search its articles and the public pages of its sources', 1, 'evo-support' );
	__( 'No department of a website uses it yet, so no Help tab shows it. A department picks it in Departments', 'evo-support' );
	__( 'Sources', 'evo-support' );
	__( 'What the assistants answer from. Each is read in the background and kept current', 'evo-support' );
	__( 'Add a source', 'evo-support' );
	__( 'No sources yet. Add one, and the assistants read it in a minute', 'evo-support' );
	__( 'Not set up', 'evo-support' );
	__( 'Who uses it', 'evo-support' );
	__( 'Assistants', 'evo-support' );
	__( 'None. Its departments answer with the team alone', 'evo-support' );
	__( 'No website offers its departments yet', 'evo-support' );
	__( 'No department uses it, so nothing answers from it', 'evo-support' );
	__( 'A department picks its knowledge bases in', 'evo-support' );
	/* translators: %s: the name of a knowledge base */
	_x( 'Delete %s', 'A knowledge base', 'evo-support' );
	__( 'Its questions go with it. A source of no other base waits under Not in any knowledge base. Articles, pages and files of your site are kept', 'evo-support' );
	/* translators: %s: the name of a knowledge base */
	_x( 'Delete %s?', 'A knowledge base', 'evo-support' );
	__( 'Its questions go with it, and its departments stop answering from it. A source of no other base waits under Not in any knowledge base. Articles, pages and files of your site are kept.', 'evo-support' );
	__( 'Delete', 'evo-support' );
	/* translators: %s: the name of a knowledge base */
	_x( '%s deleted', 'A knowledge base', 'evo-support' );
	__( 'Its help center closes, its articles answer 404 to visitors, and the Help tab of the chat stops showing it.', 'evo-support' );
	__( 'Its help center closes, and its articles answer 404 to visitors.', 'evo-support' );
	__( 'The Help tab of the chat stops showing it.', 'evo-support' );
	/* translators: 1: the name of a source, 2: the name of a knowledge base */
	_x( 'Remove %1$s from %2$s?', 'A source, a knowledge base', 'evo-support' );
	__( 'Source removed', 'evo-support' );
	/* translators: 1: how many files, 2: the names of two of them, 3: how many more */
	_n( '%1$d file: %2$s and %3$d more', '%1$d files: %2$s and %3$d more', 1, 'evo-support' );
	_x( ', ', 'Between items of a list in a sentence', 'evo-support' );
	/* translators: 1: how many files, 2: their names */
	_n( '%1$d file: %2$s', '%1$d files: %2$s', 1, 'evo-support' );
	__( 'the files', 'evo-support' );
	__( 'The assistant stops answering from them, and they are deleted from this site unless another knowledge base has them.', 'evo-support' );
	/* translators: 1: the name of a file, 2: what went wrong */
	_x( '%1$s: %2$s', 'A file, what went wrong', 'evo-support' );
	__( 'Open Articles', 'evo-support' );
	__( 'Add a question', 'evo-support' );
	__( 'The assistant stops answering from it. Nothing on your site is deleted.', 'evo-support' );
	__( 'Reading it again. Pages that did not change are kept as they are', 'evo-support' );
	__( 'Refresh now', 'evo-support' );
	__( 'The assistant stops answering from its pages. Nothing on that website changes.', 'evo-support' );
	__( 'The assistant stops asking it. Nothing on that website changes.', 'evo-support' );
	_x( 'Also in', 'The other knowledge bases a source is in', 'evo-support' );
	/* translators: %s: the name of a knowledge base */
	_x( '%s made', 'A knowledge base', 'evo-support' );
	__( 'Written in the block editor. Here they stay private, never published', 'evo-support' );
	__( 'Written in the block editor. They make its help center on this site', 'evo-support' );
	__( 'Chosen pages, or the posts of a category, kept current as they change', 'evo-support' );
	__( 'From WooCommerce, all of them or those of a category', 'evo-support' );
	__( 'PDF, Word or text, uploaded here', 'evo-support' );
	__( 'Written here, short and exact', 'evo-support' );
	__( 'An llms.txt, a sitemap, a text file or one page, read and kept current. Not in the help center, the Help tab links to them', 'evo-support' );
	__( 'An llms.txt, a sitemap, a text file or one page, read and kept current', 'evo-support' );
	__( 'Its own search, asked when a question comes. Nothing is copied here, and visitors search it only if you allow it', 'evo-support' );
	__( 'Its own search, asked when a question comes. Nothing is copied here', 'evo-support' );
	__( 'New knowledge base', 'evo-support' );
	/* translators: %s: the name of a knowledge base */
	_x( 'New knowledge base: %s', 'Its name', 'evo-support' );
	/* translators: 1: the number of this step, 2: how many steps */
	_x( 'Step %1$d of %2$d', 'A dialog of steps', 'evo-support' );
	_x( 'Next', 'A step of a dialog', 'evo-support' );
	_x( 'Back', 'A step of a dialog', 'evo-support' );
	__( 'Make the knowledge base', 'evo-support' );
	__( 'Another knowledge base has this name', 'evo-support' );
	__( 'Visitors see it only when it is public', 'evo-support' );
	__( 'What is it for', 'evo-support' );
	__( 'You can change it later on its page', 'evo-support' );
	__( 'A help center on this site and a Help tab in the chat. The assistants answer from it too', 'evo-support' );
	__( 'Only the assistants and the team. Nothing of it is shown to visitors, in the help center, the Help tab or search', 'evo-support' );
	__( 'Where does its content come from', 'evo-support' );
	__( 'Choose one or more. Each is set up on the page of the knowledge base, and you can add more later', 'evo-support' );
	__( 'From this site', 'evo-support' );
	__( 'From other websites', 'evo-support' );
	__( 'No knowledge base uses articles yet, so Articles stays out of the menu. Choose Articles written here to write them', 'evo-support' );
	__( 'Found on your websites', 'evo-support' );
	__( 'Pages your websites list for readers like the assistant. Add them to a knowledge base, and the assistant answers from them', 'evo-support' );
	__( 'Add to a base', 'evo-support' );
	_x( 'Dismiss', 'A proposal of pages to read', 'evo-support' );
	__( 'Make a knowledge base first', 'evo-support' );
	__( 'Source added. Its pages are read in the background, a few at a time', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'Add the pages of %s', 'A website', 'evo-support' );
	__( 'What to read', 'evo-support' );
	__( 'The pages the website lists for readers like the assistant', 'evo-support' );
	__( 'Every page the website lists for search engines', 'evo-support' );
	__( 'that website', 'evo-support' );
	__( 'The search did not answer', 'evo-support' );
	__( 'A WordPress site', 'evo-support' );
	_x( 'Algolia DocSearch', 'A search service', 'evo-support' );
	_x( 'Meilisearch', 'A search service', 'evo-support' );
	_x( 'Typesense', 'A search service', 'evo-support' );
	__( 'Another search, by its address', 'evo-support' );
	__( 'What answers the search', 'evo-support' );
	__( 'A WordPress site, Algolia DocSearch, Meilisearch, Typesense, or another search by its address', 'evo-support' );
	__( 'Address of the site', 'evo-support' );
	__( 'Its own search answers, at /wp-json/wp/v2/search. Checked when you add it', 'evo-support' );
	_x( 'https://example.com', 'An example address of a website', 'evo-support' );
	__( 'Application ID', 'evo-support' );
	__( 'Index', 'evo-support' );
	__( 'Address of the search', 'evo-support' );
	__( 'Where the service answers, with https', 'evo-support' );
	_x( 'https://search.example.com', 'An example address of a search service', 'evo-support' );
	__( 'Collection', 'evo-support' );
	__( 'Fields to search', 'evo-support' );
	__( 'Separated with commas', 'evo-support' );
	__( 'Search key', 'evo-support' );
	__( 'The search only key that the docs use in their own pages, never an admin key. Kept on this site, sealed', 'evo-support' );
	__( 'search key', 'evo-support' );
	__( 'Search address', 'evo-support' );
	__( 'Write {query} where the words go, after the address of the site. Asked with GET, and it must answer with JSON', 'evo-support' );
	_x( 'https://example.com/api/search?q={query}', 'An example address of a search', 'evo-support' );
	__( 'Header name', 'evo-support' );
	__( 'Optional, for a key', 'evo-support' );
	_x( 'Authorization', 'The name of a header of a request', 'evo-support' );
	__( 'Header value', 'evo-support' );
	__( 'Kept on this site, sealed', 'evo-support' );
	__( 'header value', 'evo-support' );
	__( 'Results are in', 'evo-support' );
	__( 'The list in the answer, by its name', 'evo-support' );
	__( 'Title in', 'evo-support' );
	__( 'Address in', 'evo-support' );
	__( 'Text in', 'evo-support' );
	__( 'Or a short summary, such as excerpt', 'evo-support' );
	__( 'Name in answers', 'evo-support' );
	__( 'Results to read', 'evo-support' );
	__( 'Up to 5 a search', 'evo-support' );
	__( 'Try a search', 'evo-support' );
	_x( 'Try', 'Try a search', 'evo-support' );
	/* translators: 1: how many results, 2: seconds */
	_n( '%1$d result in %2$s s. This is what the assistant reads', '%1$d results in %2$s s. This is what the assistant reads', 1, 'evo-support' );
	__( 'Visitors search it too', 'evo-support' );
	/* translators: 1: the name of a knowledge base, 2: the address of a website */
	_x( 'In the Help tab, as %1$s is public. What they type is sent to %2$s', 'A search at a website: a knowledge base, a host', 'evo-support' );
	/* translators: 1: the name of a knowledge base, 2: the address of a website */
	_x( 'Nothing is copied. When the assistant searches %1$s, its words are sent to %2$s, and what comes back is read for that answer alone. Only add a search you own or may use', 'A search at a website: a knowledge base, a host', 'evo-support' );
	__( 'Already in this knowledge base', 'evo-support' );
	__( 'Written in the block editor. They make its help center', 'evo-support' );
	__( 'Written in the block editor. Here they stay private', 'evo-support' );
	__( 'Pages', 'evo-support' );
	__( 'Chosen pages of this site', 'evo-support' );
	__( 'Posts in a category', 'evo-support' );
	__( 'New posts in it are added as they are published', 'evo-support' );
	__( 'Other content of the site', 'evo-support' );
	__( 'Of a theme or a plugin, all of it or one of its categories', 'evo-support' );
	__( 'A file', 'evo-support' );
	__( 'PDF, Word or text', 'evo-support' );
	__( 'Written here', 'evo-support' );
	__( 'Asked when a question comes. Nothing is copied here', 'evo-support' );
	__( 'A source there is', 'evo-support' );
	__( 'Of another knowledge base, or of none. It stays where it is, and answers here too', 'evo-support' );
	__( 'Question saved', 'evo-support' );
	__( 'Source changed. Its pages are read again in the background', 'evo-support' );
	__( 'Search changed. The assistants ask it from the next question', 'evo-support' );
	__( 'Search added. The assistants ask it from the next question', 'evo-support' );
	__( 'Source changed. The assistant reads it again in a minute', 'evo-support' );
	__( 'Source added. The assistant reads it in a minute', 'evo-support' );
	/* translators: %s: the title of a source */
	_x( 'Edit %s', 'A source of the assistant', 'evo-support' );
	/* translators: %s: the name of a knowledge base */
	_x( 'Add a source to %s', 'A knowledge base', 'evo-support' );
	__( 'What to add', 'evo-support' );
	__( 'Already in another knowledge base', 'evo-support' );
	__( 'Source', 'evo-support' );
	__( 'Read once, whichever knowledge bases it is in', 'evo-support' );
	/* translators: 1: the title of a source, 2: the names of knowledge bases */
	_x( '%1$s, in %2$s', 'A source, the knowledge bases it is in', 'evo-support' );
	/* translators: %s: the title of a source */
	_x( '%s, in no knowledge base', 'A source', 'evo-support' );
	__( 'Its articles are written in Articles, in the block editor. The public ones make its help center on this site', 'evo-support' );
	__( 'Its articles are written in Articles, in the block editor. In this knowledge base they stay private, for the assistants and the team', 'evo-support' );
	__( 'Every product of WooCommerce, kept current as they change', 'evo-support' );
	__( 'Category', 'evo-support' );
	__( 'This site has no post categories yet', 'evo-support' );
	__( 'Kind of content', 'evo-support' );
	__( 'New ones are added as they are published', 'evo-support' );
	/* translators: %s: a kind of content, such as Products */
	_x( 'All %s', 'A kind of content, such as Products', 'evo-support' );
	__( 'Search your pages', 'evo-support' );
	__( 'Question', 'evo-support' );
	__( 'As a visitor would ask it. The assistant finds it asked other ways too', 'evo-support' );
	__( 'Do you ship to Switzerland?', 'evo-support' );
	__( 'Drop a PDF, Word or text file here', 'evo-support' );
	_x( 'or', 'Drop a file here, or choose one', 'evo-support' );
	__( 'Choose another file', 'evo-support' );
	__( 'Choose a file', 'evo-support' );
	/* translators: %s: the name of a knowledge base */
	_x( 'The files of %s', 'A knowledge base', 'evo-support' );
	_x( 'Done', 'A dialog', 'evo-support' );
	__( 'Add the file', 'evo-support' );
	/* translators: %s: the name of a file */
	_x( 'Remove %s?', 'A file of a knowledge base', 'evo-support' );
	__( 'The assistant stops answering from it.', 'evo-support' );
	__( 'Change the question', 'evo-support' );
	__( 'Add a question and its answer', 'evo-support' );
	/* translators: %s: the name of a knowledge base */
	_x( 'Questions with answers of %s', 'A knowledge base', 'evo-support' );
	__( 'No questions yet', 'evo-support' );
	/* translators: %s: a question */
	_x( 'Remove the question “%s”?', 'A question with its answer', 'evo-support' );
	__( 'The assistant no longer answers from it.', 'evo-support' );
	__( 'Question removed', 'evo-support' );
	__( 'An llms.txt, a sitemap, a text file or one page, read as its robots.txt allows', 'evo-support' );
	_x( 'https://example.com/llms.txt', 'An example address of an llms.txt', 'evo-support' );
	__( 'Looking at the address', 'evo-support' );
	__( 'This address cannot be read', 'evo-support' );
	__( 'Only these paths', 'evo-support' );
	__( 'Leave empty for every page. Separate paths with commas', 'evo-support' );
	_x( '/docs/', 'An example path of a website', 'evo-support' );
	__( 'Skip these paths', 'evo-support' );
	_x( '/docs/rest-api/', 'An example path of a website', 'evo-support' );
	__( 'Read every page', 'evo-support' );
	__( 'Choose which pages', 'evo-support' );
	__( 'Read its Optional section too', 'evo-support' );
	/* translators: %s: how many pages */
	_n( '%s more page, which its author marked as optional', '%s more pages, which its author marked as optional', 1, 'evo-support' );
	/* translators: %d: how many sources */
	_n( '%d source', '%d sources', 1, 'evo-support' );
	/* translators: %d: how many articles */
	_n( '%d article', '%d articles', 1, 'evo-support' );
	/* translators: %s: the name of a store */
	_x( 'the products of %s', 'A knowledge base holds: the products of a store', 'evo-support' );
	/* translators: %d: how many products */
	_n( '%d product', '%d products', 1, 'evo-support' );
	/* translators: %d: how many questions */
	_n( '%d question', '%d questions', 1, 'evo-support' );
	/* translators: 1: how many posts, 2: the name of their category */
	_n( '%1$d post of %2$s', '%1$d posts of %2$s', 1, 'evo-support' );
	/* translators: 1: how many, 2: a kind of content, such as Recipes */
	_x( '%1$d of %2$s', 'A knowledge base holds: how many of a kind of content', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'the pages of %s', 'A knowledge base holds: the pages of a website', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'a search at %s', 'A knowledge base holds: a search at a website', 'evo-support' );
	/* translators: %s: the address of the help center */
	_x( 'Help center at %s and the Help tab of the chat', 'Where visitors see a knowledge base', 'evo-support' );
	/* translators: %s: the address of the help center */
	_x( 'Help center at %s', 'Where visitors see a knowledge base', 'evo-support' );
	__( 'The Help tab of the chat', 'evo-support' );
	__( 'The Help tab of the chat. No help center, as it has no articles', 'evo-support' );
	__( 'Shown nowhere yet. Its page turns on its help center and its Help tab', 'evo-support' );
	/* translators: 1: how many pages are read, 2: how many pages there are */
	_n( 'Reading %1$d of %2$d page', 'Reading %1$d of %2$d pages', 1, 'evo-support' );
	__( 'Reading', 'evo-support' );
	__( 'Up to date', 'evo-support' );
	/* translators: %d: how many pages */
	_n( '%d could not be read', '%d could not be read', 1, 'evo-support' );
	__( 'Could not read it', 'evo-support' );
	_x( 'Live', 'A search at a website, asked when a question comes', 'evo-support' );
	__( 'Waiting for its key', 'evo-support' );
	_x( 'Empty', 'A source or a knowledge base with nothing in it yet', 'evo-support' );
	/* translators: %d: how many errors */
	_n( '%d error', '%d errors', 1, 'evo-support' );
	__( 'Used by', 'evo-support' );
	__( 'A department removed', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'Where it starts chats, %s', 'A department', 'evo-support' );
	__( 'Where it starts chats', 'evo-support' );
	__( 'support', 'evo-support' );
	/* translators: %s: a support address */
	_x( 'Forwarded into the mailbox of %s', 'A support address', 'evo-support' );
	__( 'Forwarded, into no mailbox this site reads', 'evo-support' );
	/* translators: %s: the name of a mail provider */
	_x( 'Posted by %s', 'A mail provider', 'evo-support' );
	/* translators: %s: the address of a mail server */
	_x( 'Its own mailbox, %s', 'A mail server', 'evo-support' );
	__( 'Its own mailbox', 'evo-support' );
	/* translators: %s: support addresses */
	_n( 'It also brings in %s', 'It also brings in %s', 1, 'evo-support' );
	/* translators: %s: how many emails */
	_n( '%s new email today', '%s new emails today', 1, 'evo-support' );
	__( 'Answers sent from itself', 'evo-support' );
	__( 'Answers sent by this site, replies asked to it', 'evo-support' );
	/* translators: %s: a time */
	_x( 'Not checked since %s', 'A time', 'evo-support' );
	__( 'Password refused', 'evo-support' );
	__( 'The mailbox did not let this site in.', 'evo-support' );
	__( 'Connected', 'evo-support' );
	__( 'Not checked yet', 'evo-support' );
	__( 'More addresses', 'evo-support' );
	__( 'For another website or department, such as wholesale@ or help@ of another website. Each answers from its own address.', 'evo-support' );
	__( 'Support addresses', 'evo-support' );
	__( 'Each brings its emails in and answers from itself. People get their answers from the address they wrote to.', 'evo-support' );
	_x( 'Main', 'The main support address', 'evo-support' );
	__( 'Tickets on', 'evo-support' );
	_x( 'Open', 'A support address', 'evo-support' );
	/* translators: 1: the name of a website, 2: the name of a department */
	_x( '%1$s · %2$s', 'A website and a department', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( '%s has no address of its own.', 'A website', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'Add one for %s', 'A website', 'evo-support' );
	/* translators: %s: the main support address */
	_x( 'Its emails go from %s, the main address.', 'The main support address', 'evo-support' );
	/* translators: %s: a support address */
	_x( '%s added', 'A support address', 'evo-support' );
	__( 'Forwarded into another mailbox', 'evo-support' );
	_x( 'Simplest', 'The easiest way an address brings its emails in', 'evo-support' );
	__( 'Forward it there at your mail service. Nothing more to fill in here', 'evo-support' );
	__( 'Its own mailbox, checked every minute', 'evo-support' );
	/* translators: %s: the main support address */
	_x( 'Its mail server and password, as for %s', 'The main support address', 'evo-support' );
	__( 'Your mail provider, as each email arrives', 'evo-support' );
	/* translators: %s: the name of a mail provider */
	_x( 'On the route %s already posts to, with the same signing key', 'A mail provider', 'evo-support' );
	__( 'Add the address', 'evo-support' );
	__( 'An address of yours that people write to.', 'evo-support' );
	__( 'For the website', 'evo-support' );
	__( 'New emails to it open their tickets here.', 'evo-support' );
	__( 'Where the website starts chats', 'evo-support' );
	/* translators: %s: a support address */
	_x( '%s is for this website and department already. New emails to either open their tickets there, and chats send their emails from the first in the list.', 'A support address', 'evo-support' );
	__( 'Brought in from', 'evo-support' );
	__( 'Into the mailbox of', 'evo-support' );
	__( 'Mail server', 'evo-support' );
	__( 'IMAP, over TLS.', 'evo-support' );
	__( 'Port', 'evo-support' );
	__( 'Password', 'evo-support' );
	__( 'Kept on this site, encrypted.', 'evo-support' );
	/* translators: 1: a support address, 2: the support address it forwards to, 3: an example of a plus address */
	_x( 'At your mail service, forward %1$s to %2$s, its plus addresses too, such as %3$s. Then send a test email from the page of the address.', 'Two support addresses, a plus address', 'evo-support' );
	/* translators: %1$s: the name of a mail provider */
	_x( 'Point %1$s at the route it already posts to, for this address too. The page of the address then sends a test email.', 'A mail provider', 'evo-support' );
	/* translators: 1: a day, 2: a time */
	_x( '%1$s at %2$s', 'A day and a time', 'evo-support' );
	/* translators: %s: the address the site sends email as */
	_x( 'Answers go from %s until a test passes.', 'The sender of the site', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'Sent to %s. Waiting for it to come back…', 'An address', 'evo-support' );
	/* translators: 1: an email address, 2: a support address, 3: how many seconds */
	_n( 'Sent to %1$s and back in the mailbox of %2$s in %3$d second.', 'Sent to %1$s and back in the mailbox of %2$s in %3$d seconds.', 1, 'evo-support' );
	__( 'Replies with the conversation added come back.', 'evo-support' );
	__( 'It came back, but failed the sender checks of your domain.', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'It came back from %s, as the mail of this site sends it.', 'An address', 'evo-support' );
	/* translators: %s: a support address */
	_x( 'It did not come back in 3 minutes. Check that %s forwards its plus addresses too. Until then replies ask for the plain address.', 'An address', 'evo-support' );
	__( 'The mail of this site could not send it.', 'evo-support' );
	/* translators: %s: a support address */
	_x( '%s saved', 'A support address', 'evo-support' );
	/* translators: %s: a support address */
	_x( 'Remove %s?', 'A support address', 'evo-support' );
	/* translators: %s: a support address */
	_x( '%s removed', 'A support address', 'evo-support' );
	_x( 'Forwarded', 'A support address', 'evo-support' );
	_x( 'Posted by the provider', 'A support address', 'evo-support' );
	_x( 'Its own mailbox', 'A support address', 'evo-support' );
	/* translators: 1: how many emails, 2: a support address before its @ */
	_n( '%1$s email brought in today by the mailbox of %2$s.', '%1$s emails brought in today by the mailbox of %2$s.', 1, 'evo-support' );
	/* translators: %s: a time */
	_x( 'The last at %s', 'A time', 'evo-support' );
	__( 'All addresses', 'evo-support' );
	/* translators: 1: the name of a website, 2: the name of a department, 3: how many tickets */
	_n( '%1$s, %2$s. %3$s ticket this month', '%1$s, %2$s. %3$s tickets this month', 1, 'evo-support' );
	__( 'Send a test email', 'evo-support' );
	__( 'Where it is for', 'evo-support' );
	/* translators: %s: the name of the sender */
	_x( 'Its answers carry the name of the website, %s', 'The sender of an email', 'evo-support' );
	__( 'New emails to it open their tickets here, and its members hear of them.', 'evo-support' );
	/* translators: 1: the name of a department, 2: the name of a website */
	_x( 'Chats in %1$s on %2$s send their emails from this address too.', 'A department, a website', 'evo-support' );
	/* translators: %s: the name of a mail provider */
	_x( '%s, set up in Shared by every address', 'A mail provider', 'evo-support' );
	__( 'New emails to this address', 'evo-support' );
	__( 'Become tickets', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'Each new email opens a ticket in %s, answered by email from the inbox.', 'A department', 'evo-support' );
	__( 'the department where the website starts chats', 'evo-support' );
	__( 'From when', 'evo-support' );
	/* translators: %s: a day and a time */
	_x( 'Since %s, when it was added.', 'A day and a time', 'evo-support' );
	__( 'Turned on, it takes the emails that arrive from then on.', 'evo-support' );
	__( 'Emails taken', 'evo-support' );
	/* translators: %s: a support address before its @ */
	_x( 'As the mailbox of %s takes them, marked read and left in the inbox.', 'A support address', 'evo-support' );
	__( 'As the mailbox it is read in takes them.', 'evo-support' );
	__( 'Marked read and left in the inbox', 'evo-support' );
	__( 'Your mail app still has them', 'evo-support' );
	__( 'Moved to a folder', 'evo-support' );
	__( 'Out of the inbox of your mail app', 'evo-support' );
	__( 'Folder', 'evo-support' );
	__( 'Each is taken as your provider posts it.', 'evo-support' );
	__( 'Answers by email', 'evo-support' );
	__( 'Sent from', 'evo-support' );
	__( 'The name of the member and this address. Your mail must be allowed to send as it', 'evo-support' );
	/* translators: %s: a support address before its @ */
	_x( 'The sender of this site, with replies asked to %s', 'A support address before its @', 'evo-support' );
	__( 'Save the changes to test it.', 'evo-support' );
	__( 'Remove this address', 'evo-support' );
	/* translators: 1: how many conversations, 2: the main support address */
	_n( 'Its %1$s open conversation then answers from %2$s.', 'Its %1$s open conversations then answer from %2$s.', 1, 'evo-support' );
	/* translators: %s: the main support address */
	_x( 'Its conversations then answer from %s.', 'The main support address', 'evo-support' );
	/* translators: %s: a support address before its @ */
	_x( 'Replies to its earlier emails still come in while it forwards to %s.', 'A support address', 'evo-support' );
	__( 'Replies to its earlier emails still come in while its mailbox forwards to one this site reads.', 'evo-support' );
	/* translators: %s: how many addresses */
	_n( '%s address forwarded into its mailbox goes into the mailbox of the main address.', '%s addresses forwarded into its mailbox go into the mailbox of the main address.', 1, 'evo-support' );
	_x( 'Email', 'A department: its support address', 'evo-support' );
	__( 'New emails to it open their tickets here, and its answers by email go from it. Set in Settings, Email.', 'evo-support' );
	__( 'Open the address', 'evo-support' );
	/* translators: 1: a support address, 2: the name of a website */
	_x( '%1$s on %2$s', 'A support address, a website', 'evo-support' );
	__( 'Without an address of its own.', 'evo-support' );
	/* translators: %s: support addresses, each with its website */
	_x( 'Its emails go from the address of each website it is on, %s.', 'Support addresses on websites', 'evo-support' );
	__( 'Its emails go from the address of each website it is on.', 'evo-support' );
	_x( 'Email', 'A website: its support address', 'evo-support' );
	__( 'Email is not set up yet, so replies to the emails of its visitors cannot come back.', 'evo-support' );
	__( 'Set up email', 'evo-support' );
	/* translators: 1: the name of the sender, 2: a support address, 3: the name of a department */
	_x( 'Its visitors get their emails from %1$s <%2$s>, and new emails to it open tickets in %3$s.', 'A sender, an address, a department', 'evo-support' );
	/* translators: 1: the name of the sender, 2: the main support address, 3: the name of this site */
	_x( 'Its visitors get their emails from %1$s <%2$s>, the main address, with a footer that says the team of %3$s answers.', 'A sender, an address, this site', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'Add an address for %s', 'A website', 'evo-support' );
	/* translators: %s: the main support address */
	_x( '%s for every website without an address of its own.', 'The main support address', 'evo-support' );
	/* translators: %s: a support address */
	_x( 'Emails from %s', 'A website in the list: its own support address', 'evo-support' );
	/* translators: %s: the main support address */
	_x( 'Emails from %s, the main address. Add one of its own on its page.', 'A website in the list: the main support address', 'evo-support' );
	__( 'Your support address', 'evo-support' );
	__( 'An address of yours, read by this site itself. Emails never pass through WordPlus Cloud.', 'evo-support' );
	__( 'Where your provider sends each email to your support address, in its inbound settings.', 'evo-support' );
	__( 'Add the password of its mailbox to bring its emails in.', 'evo-support' );
	_x( 'Answer', 'A kind of email sent', 'evo-support' );
	_x( 'Chat closed', 'A kind of email sent', 'evo-support' );
	_x( 'Request news', 'A kind of email sent', 'evo-support' );
	_x( 'Reminder', 'A kind of email sent', 'evo-support' );
	_x( 'Request', 'A kind of email sent', 'evo-support' );
	_x( 'We got your email', 'A kind of email sent', 'evo-support' );
	_x( 'Link to requests', 'A kind of email sent', 'evo-support' );
	_x( 'Copy of a form', 'A kind of email sent', 'evo-support' );
	_x( 'Open the conversation', 'A row of the log of emails', 'evo-support' );
	__( 'Email is then not set up again. Its password and its mail server are forgotten, and new emails to it no longer come in. Conversations and the emails already sent stay, and accounts of mail services stay under Saved accounts.', 'evo-support' );
	__( 'New emails', 'evo-support' );
	__( 'Connect your support address, and people can write to you by email and get their answers there. Replies to the emails of your chats come back into the chat.', 'evo-support' );
	__( 'Start with one address. Add more any time, one for each website or department, each with its own mailbox and its own way to send.', 'evo-support' );
	/* translators: %s: a support address */
	_x( 'Remove %s', 'A support address', 'evo-support' );
	__( 'Evo Support', 'evo-support' );
	/* translators: %s: a support address before its @ */
	_x( 'Should new emails to %s become tickets?', 'A support address before its @', 'evo-support' );
	__( 'Replies to the emails of your chats always come in. This is about the emails that start something new', 'evo-support' );
	__( 'Yes, each new email opens a ticket', 'evo-support' );
	__( 'From its sender, with its subject and its files, answered by email from the inbox', 'evo-support' );
	__( 'No, only replies to your chats come in', 'evo-support' );
	__( 'You can turn it on later in Settings, Email', 'evo-support' );
	__( 'Newsletters, mailing lists, automatic replies and what your mail service put in spam stay in the mailbox. The emails already there stay as they are', 'evo-support' );
	__( 'Email is set up', 'evo-support' );
	__( 'Opens are on for every address', 'evo-support' );
	__( 'Replies by email moved here', 'evo-support' );
	__( 'The mailbox of replies was in Notifications. It is the same mailbox, and now it can bring in new emails too.', 'evo-support' );
	__( 'See when your answers are opened', 'evo-support' );
	__( 'Turn Opens on', 'evo-support' );
	__( 'Each address can show when an answer was opened, by a tiny picture in the email. It stayed off for your addresses, and each one can turn it on or off on its page. Opens are approximate: some mail apps load pictures by themselves, and some never do.', 'evo-support' );
	/* translators: %s: how many addresses */
	_n( '%s address.', '%s addresses.', 1, 'evo-support' );
	/* translators: %s: how many addresses */
	_n( '%s needs attention', '%s need attention', 1, 'evo-support' );
	__( '1 address. It brings its emails in and sends its answers', 'evo-support' );
	/* translators: %s: how many addresses */
	__( '%s addresses. All bring their emails in and send their answers', 'evo-support' );
	__( 'Enter a new key', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( '%s, where it starts chats', 'A website', 'evo-support' );
	/* translators: 1: the name of a website, 2: the name of a department */
	_x( '%1$s, %2$s', 'A website and a department', 'evo-support' );
	__( 'Emails of the team', 'evo-support' );
	/* translators: %s: the name of a mail plugin */
	_x( 'New chats, new tickets and notices go by the WordPress mail of this site, now through %s.', 'A mail plugin', 'evo-support' );
	__( 'New chats, new tickets and notices go by the WordPress mail of this site.', 'evo-support' );
	__( 'Settings, Notifications', 'evo-support' );
	__( 'This account is not on this site any more.', 'evo-support' );
	/* translators: %s: the address being added */
	_x( 'Add an address %s', 'A support address being added', 'evo-support' );
	__( 'Emails never pass through WordPlus Cloud', 'evo-support' );
	__( 'its own mailbox', 'evo-support' );
	__( 'Check both', 'evo-support' );
	__( 'Answers', 'evo-support' );
	__( 'How they look to people who wrote by email', 'evo-support' );
	__( 'The name of the member who answers is shown with it', 'evo-support' );
	/* translators: %s: the way the mail goes out, such as the WordPress mail of this site */
	_x( 'Through %s, as set above', 'A way out of an address', 'evo-support' );
	__( 'Through its own way out, as set above', 'evo-support' );
	__( 'Once a test passes, through the WordPress mail of this site', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'Each new email opens a ticket in %s', 'A department', 'evo-support' );
	/* translators: %s: a day and a time */
	_x( 'Since %s, when it was turned on.', 'A day and a time', 'evo-support' );
	__( 'Emails sent', 'evo-support' );
	__( 'This is the first address, which the others fall back to. Remove the other addresses first.', 'evo-support' );
	__( 'Email is then not set up again, and you can set it up from the start.', 'evo-support' );
	/* translators: %s: the names of departments */
	_n( '%s uses these', '%s use these', 1, 'evo-support' );
	_x( 'Light', 'The colour scheme of the chat', 'evo-support' );
	_x( 'Dark', 'The colour scheme of the chat', 'evo-support' );
	_x( 'The font of the page', 'The font of the chat', 'evo-support' );
	_x( 'System', 'The font of the chat: the font of the device', 'evo-support' );
	_x( 'Humanist', 'The font of the chat', 'evo-support' );
	_x( 'Geometric', 'The font of the chat', 'evo-support' );
	_x( 'Rounded', 'The font of the chat', 'evo-support' );
	_x( 'Classic serif', 'The font of the chat', 'evo-support' );
	_x( 'Old style serif', 'The font of the chat', 'evo-support' );
	_x( 'Monospace', 'The font of the chat', 'evo-support' );
	__( 'Only fonts already on the device of the visitor. Nothing is loaded from another service.', 'evo-support' );
	__( '1 working day', 'evo-support' );
	/* translators: %d: how many working days */
	_x( '%d working days', 'A time to answer', 'evo-support' );
	__( '1 hour', 'evo-support' );
	/* translators: %d: how many hours */
	_x( '%d hours', 'A time to answer', 'evo-support' );
	/* translators: 1: the time to answer Normal, 2: the time to answer High, 3: the time to answer Urgent */
	_x( 'Normal %1$s, High %2$s, Urgent %3$s', 'Answer times of the three priorities', 'evo-support' );
	/* translators: %s: the times to answer */
	_x( '%s, within office hours', 'Answer times that count only office hours', 'evo-support' );
	/* translators: %s: office hours, such as Monday to Friday 9:00 to 17:00 */
	_x( 'Office hours: %s', 'A department: its own office hours', 'evo-support' );
	__( 'No office hours', 'evo-support' );
	__( 'Office hours: site default', 'evo-support' );
	__( 'Its own line outside them', 'evo-support' );
	__( 'Online outside the hours: on', 'evo-support' );
	__( 'Online outside the hours: off', 'evo-support' );
	__( 'While nobody answers: a message', 'evo-support' );
	__( 'While nobody answers: the assistant', 'evo-support' );
	__( 'While nobody answers: site default', 'evo-support' );
	/* translators: 1: the time to answer Normal, 2: the time to answer High, 3: the time to answer Urgent */
	_x( 'Answer times %1$s, %2$s, %3$s', 'A department: its own answer times, short', 'evo-support' );
	__( 'No answer times', 'evo-support' );
	__( 'Answer times: site default', 'evo-support' );
	__( 'Welcome line', 'evo-support' );
	/* translators: %d: how many days */
	_x( '%dd', 'A time to answer in days, short', 'evo-support' );
	/* translators: %d: how many hours */
	_x( '%dh', 'A time to answer in hours, short', 'evo-support' );
	__( 'Own colour', 'evo-support' );
	__( 'Own button icon', 'evo-support' );
	__( 'Own corner', 'evo-support' );
	__( 'Own welcome line', 'evo-support' );
	/* translators: %s: a colour scheme, such as Dark */
	_x( '%s scheme', 'A website: its own colour scheme', 'evo-support' );
	/* translators: %s: the name of a font */
	_x( 'Font %s', 'A website: its own font', 'evo-support' );
	__( 'Files off', 'evo-support' );
	__( 'Calls off', 'evo-support' );
	__( 'Guiding off', 'evo-support' );
	__( 'Invitations off', 'evo-support' );
	__( 'Help tab off', 'evo-support' );
	__( 'Fill the window off', 'evo-support' );
	_x( 'Beside the button and first in the chat', 'Where the welcome line shows', 'evo-support' );
	_x( 'Only first in the chat', 'Where the welcome line shows', 'evo-support' );
	_x( 'colour', 'A part of the look of a website', 'evo-support' );
	_x( 'button icon', 'A part of the look of a website', 'evo-support' );
	_x( 'corner', 'A part of the look of a website', 'evo-support' );
	_x( 'welcome line', 'A part of the look of a website', 'evo-support' );
	_x( 'card beside the button', 'A part of the look of a website', 'evo-support' );
	_x( 'colour scheme', 'A part of the look of a website', 'evo-support' );
	_x( 'font', 'A part of the look of a website', 'evo-support' );
	/* translators: %s: the parts of the look, such as colour and font */
	_x( 'Its own %s', 'The parts of the look a website sets of its own', 'evo-support' );
	__( 'All the site default', 'evo-support' );
	_x( 'The chat', 'A heading of the Settings sidebar: Websites, Files, Calls, Integrations', 'evo-support' );
	_x( 'Team', 'A heading of the Settings sidebar: Team, Departments, Saved replies, Notifications', 'evo-support' );
	_x( 'Tickets and email', 'A heading of the Settings sidebar: Tickets, Forms, Email', 'evo-support' );
	_x( 'AI and knowledge', 'A heading of the Settings sidebar: Knowledge base, AI assistants, MCP servers, AI agents', 'evo-support' );
	_x( 'Visitors and privacy', 'A heading of the Settings sidebar: Visitors, Invitations, Blocked visitors, Encryption', 'evo-support' );
	__( 'Get started', 'evo-support' );
	__( 'Integrations', 'evo-support' );
	__( 'Team', 'evo-support' );
	__( 'Identities', 'evo-support' );
	__( 'Notifications', 'evo-support' );
	__( 'Tickets', 'evo-support' );
	_x( 'Email', 'A tab of Settings', 'evo-support' );
	__( 'Knowledge base', 'evo-support' );
	__( 'MCP servers', 'evo-support' );
	__( 'Visitors', 'evo-support' );
	__( 'Invitations', 'evo-support' );
	__( 'Blocked visitors', 'evo-support' );
	__( 'Encryption', 'evo-support' );
	_x( 'Settings', 'Page title', 'evo-support' );
	__( 'Claude, ChatGPT, Claude Code, Cursor or another AI app reads and answers chats and keeps the knowledge base, and for an administrator sets up the plugin. Each signs in as a member of your team', 'evo-support' );
	__( 'Better Messages', 'evo-support' );
	/* translators: %s: a version number */
	__( 'Found on this site, version %s. Your visitors and members already have its chat button.', 'evo-support' );
	__( 'Found on this site. Your visitors and members already have its chat button.', 'evo-support' );
	__( 'Found', 'evo-support' );
	__( 'Needs Better Messages 3.2', 'evo-support' );
	__( 'Update Better Messages to show the chat as tabs of its messenger.', 'evo-support' );
	__( 'Open the chat from Better Messages', 'evo-support' );
	__( 'Live chat becomes a tab of its chat button, its Messages page and its phone view, with Help beside it where help shows in the chat. The Evo Support button then shows only where Better Messages shows nothing.', 'evo-support' );
	__( 'Order, names and bars', 'evo-support' );
	__( 'Better Messages lists the tabs with its own in its Appearance, Mini widgets: drag them into place, rename them, give them an icon, or switch them off on the mini widgets, the side panel or the phone view. Until you place them they come first, and on the side panel after Messages for a member signed in. Where both are off, the Evo Support button shows instead.', 'evo-support' );
	__( 'Open Appearance', 'evo-support' );
	__( 'Phones', 'evo-support' );
	__( 'Better Messages shows no button on phones, so the Evo Support button stays there.', 'evo-support' );
	__( 'Turn on the phone button in Better Messages', 'evo-support' );
	__( 'Guests', 'evo-support' );
	__( 'Guest chat is on in Better Messages, so guests find Live chat in its button too, with no sign-in first.', 'evo-support' );
	__( 'Guest chat is off in Better Messages, so it shows guests nothing and they keep the Evo Support button.', 'evo-support' );
	__( 'Message sound', 'evo-support' );
	__( 'A reply from the team plays the Better Messages message sound, unless the chat is already in front of them. Each person hears it as they set sounds in Better Messages, and not at all with sounds off or in Do not disturb.', 'evo-support' );
	__( 'How it looks', 'evo-support' );
	__( 'Inside Better Messages the chat takes its colours, its light or dark look and its size. Your colour stays on the Evo Support button.', 'evo-support' );
	__( 'A store page with the Better Messages button open on Live chat', 'evo-support' );
	/* translators: 1: the name of a source, 2: the names of knowledge bases */
	_x( '%1$s: in %2$s', 'An integration source, its knowledge bases', 'evo-support' );
	/* translators: %s: the name of a source */
	_x( '%s: in no knowledge base, so nothing answers from it.', 'An integration source', 'evo-support' );
	__( 'Add it to one', 'evo-support' );
	__( 'Other plugins', 'evo-support' );
	__( 'Any plugin can add its own', 'evo-support' );
	__( 'For developers', 'evo-support' );
	__( 'Bookings, memberships, courses and forums come in the same way, each in a section here.', 'evo-support' );
	__( 'under $0.01', 'evo-support' );
	/* translators: %s: the day of the price list */
	_x( 'Prices of %s, from WordPlus Cloud', 'The day of the price list of the AI models', 'evo-support' );
	/* translators: %s: the day of the price list */
	_x( 'Prices of %s, from this version of the plugin', 'The day of the price list of the AI models', 'evo-support' );
	__( 'Fast', 'evo-support' );
	__( 'Most capable', 'evo-support' );
	/* translators: 1: how many answers, such as 142 answers, 2: how many chats, such as 61 chats */
	_x( '%1$s in %2$s', 'An assistant: its answers in its chats', 'evo-support' );
	__( 'No answers yet', 'evo-support' );
	/* translators: 1: the cost in US dollars, 2: the cost of one chat */
	_x( 'about %1$s, %2$s a chat', 'The cost of an assistant this month', 'evo-support' );
	/* translators: 1: its answers in its chats, such as 142 answers in 61 chats, 2: how many of those chats ended without the team */
	_x( '%1$s, %2$s of them without the team', 'An assistant this month', 'evo-support' );
	__( 'The assistant cannot answer on this site', 'evo-support' );
	__( 'That assistant is gone', 'evo-support' );
	__( 'It was removed. Its past answers keep its name and photo.', 'evo-support' );
	__( 'Providers', 'evo-support' );
	__( 'The prices of each model, from the WordPlus SDK, the same for every WordPlus plugin on this site.', 'evo-support' );
	__( 'Prices of models', 'evo-support' );
	__( 'Asked for when you click Check for new prices.', 'evo-support' );
	/* translators: 1: the price of a million tokens in, 2: the price of a million tokens out */
	_x( '%1$s in and %2$s out a million tokens', 'The prices of a model', 'evo-support' );
	/* translators: %s: a day, such as 3 March */
	_x( 'Its answers since %s are counted again.', 'A model priced by a newer price list', 'evo-support' );
	/* translators: 1: the name of an AI model, 2: its prices in and out */
	_x( '%1$s is priced now, at %2$s.', 'A model, its prices', 'evo-support' );
	/* translators: %s: the name of an AI model */
	_x( '%s has no price now, so its answers from now on are counted as not priced.', 'A model', 'evo-support' );
	/* translators: 1: the name of an AI model, 2: its new prices, 3: its old prices */
	_x( '%1$s costs %2$s now, where it cost %3$s.', 'A model, its new prices, its old prices', 'evo-support' );
	__( 'These are the newest prices', 'evo-support' );
	__( 'Checked with WordPlus Cloud just now.', 'evo-support' );
	__( 'No price changed.', 'evo-support' );
	/* translators: %s: how many more models */
	_n( '%s more model changed.', '%s more models changed.', 1, 'evo-support' );
	__( 'Nothing else changed.', 'evo-support' );
	/* translators: %s: the day of the price list */
	_x( 'New prices came in, of %s', 'The day of the price list of the AI models', 'evo-support' );
	__( 'WordPlus Cloud did not answer, so the prices stay as they were. Try again later.', 'evo-support' );
	__( 'Check for new prices', 'evo-support' );
	/* translators: %s: a time */
	_x( 'Paused until %s, then tried again', 'A tool of an MCP server', 'evo-support' );
	__( 'Waits for a sign in on the page of its server', 'evo-support' );
	__( 'Paused as changed on the server', 'evo-support' );
	__( 'Only for a signed-in visitor: the site fills the email', 'evo-support' );
	/* translators: %s: the names of other assistants */
	_x( 'Also used by %s', 'Assistants that use a tool', 'evo-support' );
	_x( ' and ', 'Between two names', 'evo-support' );
	/* translators: %s: the line visitors read while the tool runs */
	_x( 'Visitors read: %s', 'The line of a tool', 'evo-support' );
	__( 'Looking that up', 'evo-support' );
	/* translators: %s: a day */
	_x( 'New since %s, off on the page of the server', 'A tool of an MCP server', 'evo-support' );
	__( 'Off on the page of the server', 'evo-support' );
	__( 'This site', 'evo-support' );
	/* translators: %s: a time */
	_x( 'Not answering since %s', 'An MCP server', 'evo-support' );
	/* translators: %s: the names of who approves, or The team */
	_x( '%s approves, or an administrator', 'Who approves a tool', 'evo-support' );
	__( 'What it may use while it answers. Visitors read the line of a tool while it runs.', 'evo-support' );
	__( 'It may look up', 'evo-support' );
	__( 'Runs by itself, while the visitor reads the line of the tool.', 'evo-support' );
	__( 'It may ask the team to do', 'evo-support' );
	__( 'Never run before a member of the team approves it in the inbox.', 'evo-support' );
	__( 'A tool that is off shows here once it is on, on the page of its server', 'evo-support' );
	__( 'What they add', 'evo-support' );
	__( 'No outside tools chosen', 'evo-support' );
	/* translators: 1: how many tools, 2: how many tokens */
	_n( 'The %1$s outside tool chosen adds about %2$s tokens to each request', 'The %1$s outside tools chosen add about %2$s tokens to each request', 1, 'evo-support' );
	/* translators: %s: the name of an AI model */
	_x( 'under $0.0001 on %s', 'What tools add to a request', 'evo-support' );
	/* translators: 1: a price in US dollars, 2: the name of an AI model */
	_x( 'about %1$s on %2$s', 'What tools add to a request', 'evo-support' );
	__( 'Its answers cost what they cost today.', 'evo-support' );
	__( 'An answer that calls a tool sends one more request, with the result in it.', 'evo-support' );
	/* translators: %s: how many of the tools */
	_n( '%s of them waits for the team, and the answer after an approval is one more.', '%s of them wait for the team, and the answer after an approval is one more.', 1, 'evo-support' );
	__( 'None of them waits for the team.', 'evo-support' );
	/* translators: %s: a price in US dollars */
	_x( 'About %s a chat, at the length of the chats of this site', 'The price of a model', 'evo-support' );
	/* translators: %s: a price in US dollars */
	_x( 'About %s a chat, at the length of a typical chat', 'The price of a model', 'evo-support' );
	/* translators: %s: the name of a provider of AI models */
	_x( 'Add the API key of your %s account to see its models.', 'A provider', 'evo-support' );
	/* translators: %s: what the provider said was wrong */
	_x( 'The models of your account could not be read. %s', 'Why, as the provider said', 'evo-support' );
	/* translators: %s: the name of a provider of AI models */
	_x( 'Reading the models of your %s account.', 'A provider', 'evo-support' );
	/* translators: %s: the name of a provider of AI models */
	_x( 'The models of your %s account.', 'A provider', 'evo-support' );
	/* translators: %s: the name of an AI model */
	_x( 'Your price of %s saved', 'A model', 'evo-support' );
	/* translators: %s: the name of an AI model */
	_x( '%s counts at the price of the catalogue again', 'A model', 'evo-support' );
	/* translators: %s: the name of an AI model */
	_x( 'Your price of %s, in US dollars a million tokens', 'A model', 'evo-support' );
	__( 'For every assistant on this model, over the price of the catalogue. An empty cache price is the input price, and 0 is free.', 'evo-support' );
	/* translators: %s: the name of a provider of AI models */
	_x( 'The prices of %s', 'A provider of AI models', 'evo-support' );
	__( 'Input', 'evo-support' );
	__( 'Output', 'evo-support' );
	__( 'Cache read', 'evo-support' );
	__( 'Cache write', 'evo-support' );
	__( 'Save price', 'evo-support' );
	/* translators: 1: the price of a million tokens in, 2: the price of a million tokens out */
	_x( 'The catalogue says %1$s in and %2$s out a million tokens. Your price counts over it.', 'A model with a price the site set', 'evo-support' );
	__( 'Set its price', 'evo-support' );
	__( 'Use the catalogue price', 'evo-support' );
	__( 'Remove your price', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor */
	_x( 'A reply drafted for %1$s, to %2$s', 'A draft of an assistant: the team member, the visitor', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor */
	_x( 'A reply of %1$s rewritten, to %2$s', 'A reply rewritten by an assistant: the team member, the visitor', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Tried in Settings, by %s', 'A question tried on an assistant', 'evo-support' );
	__( 'Tried in Settings', 'evo-support' );
	/* translators: 1: the names of departments, 2: the names of websites */
	_x( 'Answers in %1$s, on %2$s', 'An assistant: its departments, the website', 'evo-support' );
	/* translators: %s: the names of departments */
	_x( 'Answers in %s', 'An assistant: its departments', 'evo-support' );
	/* translators: 1: the names of knowledge bases, 2: the names of departments */
	_x( '%1$s, from %2$s', 'The knowledge bases of an assistant, its departments', 'evo-support' );
	/* translators: 1: its answers in its chats, such as 142 answers in 61 chats, 2: how many of those chats used outside tools */
	_x( '%1$s, %2$s of them with outside tools.', 'An assistant this month', 'evo-support' );
	/* translators: 1: a cost in US dollars, 2: the name of a provider of AI models, 3: a cost in US dollars */
	_x( 'About %1$s on your %2$s account. The same answers without tools would have cost about %3$s.', 'The cost of an assistant this month', 'evo-support' );
	/* translators: 1: a cost in US dollars, 2: the name of a provider of AI models, 3: the cost of one chat */
	_x( 'About %1$s on your %2$s account, %3$s a chat.', 'The cost of an assistant this month', 'evo-support' );
	__( 'No answers yet this month.', 'evo-support' );
	__( 'asked the team', 'evo-support' );
	/* translators: 1: the name of a department, 2: the name of the department the chat came from */
	_x( '%1$s, moved from %2$s', 'A department, the department a chat came from', 'evo-support' );
	__( 'Counted at your price of its model.', 'evo-support' );
	__( 'Its chats in the inbox', 'evo-support' );
	__( 'Its answers this month', 'evo-support' );
	__( 'Requests', 'evo-support' );
	__( 'Its answers show here, each with its tokens and its cost.', 'evo-support' );
	/* translators: 1: how many rows are shown, 2: how many there are */
	_n( 'Shown %1$s of %2$s, in US dollars. A cost keeps the price it was counted with.', 'Shown %1$s of %2$s, in US dollars. A cost keeps the price it was counted with.', 1, 'evo-support' );
	__( 'A result is counted in each request that carries it. No provider charges for a call itself.', 'evo-support' );
	__( 'Older answers', 'evo-support' );
	/* translators: %s: the name of who approved */
	_x( 'after %s approved', 'An answer of the assistant, then the name of a tool', 'evo-support' );
	__( 'after the team approved', 'evo-support' );
	/* translators: %s: the name of who declined */
	_x( 'after %s declined', 'An answer of the assistant, then the name of a tool', 'evo-support' );
	__( 'after the team declined', 'evo-support' );
	__( 'after the visitor cancelled', 'evo-support' );
	__( 'after nobody answered', 'evo-support' );
	/* translators: 1: how many were approved, 2: the names of who approved them, 3: how many were declined */
	_x( '%1$s approved by %2$s, %3$s declined', 'Requests for the team: how many, who approved them, how many declined', 'evo-support' );
	/* translators: 1: how many were approved, 2: how many were declined */
	_x( '%1$s approved, %2$s declined', 'Requests for the team', 'evo-support' );
	/* translators: %s: a number */
	_x( '%s percent', 'A share of the tokens', 'evo-support' );
	/* translators: %s: how many tokens */
	_x( '%s tokens', 'A part of the tokens of a month', 'evo-support' );
	/* translators: %s: how many requests */
	_n( '%s request to the model', '%s requests to the model', 1, 'evo-support' );
	__( 'Tool calls', 'evo-support' );
	/* translators: %s: how many tool calls failed */
	_x( '%s failed, the visitor never told', 'Tool calls of a month', 'evo-support' );
	__( 'Requests for the team', 'evo-support' );
	__( 'Cost', 'evo-support' );
	/* translators: %s: a cost in US dollars */
	_x( '%s of it for the tools', 'The cost of a month', 'evo-support' );
	/* translators: %s: how many tokens */
	_x( 'Where the %s tokens in went', 'The tokens of a month', 'evo-support' );
	/* translators: %s: how many tokens */
	_x( 'and %s out', 'The tokens of a month', 'evo-support' );
	__( 'Where the tokens went', 'evo-support' );
	__( 'Instructions and the chat', 'evo-support' );
	__( 'Sent again in the second request after a call', 'evo-support' );
	__( 'Knowledge base passages', 'evo-support' );
	__( 'From its knowledge bases', 'evo-support' );
	__( 'Descriptions of the tools', 'evo-support' );
	/* translators: 1: how many tokens, 2: how many requests */
	_n( '%1$s tokens in each of %2$s request', '%1$s tokens in each of %2$s requests', 1, 'evo-support' );
	__( 'Results of the tools', 'evo-support' );
	__( 'Cut at 8,000 characters each', 'evo-support' );
	/* translators: 1: how many tokens, 2: a number */
	_x( 'From the outside tools: %1$s, or %2$s percent', 'The tokens of a month', 'evo-support' );
	/* translators: %s: the name of a month */
	_x( 'Outside tools in %s', 'A month', 'evo-support' );
	__( 'Its outside tools this month', 'evo-support' );
	__( 'Tool', 'evo-support' );
	__( 'The team approves', 'evo-support' );
	/* translators: %s: how many tools */
	_n( '%s tool', '%s tools', 1, 'evo-support' );
	__( 'Failed', 'evo-support' );
	/* translators: 1: how many were approved, 2: how many were asked */
	_x( '%1$s of %2$s', 'Requests approved', 'evo-support' );
	__( 'Average time', 'evo-support' );
	__( 'Tokens of its results', 'evo-support' );
	__( 'Its description, each request', 'evo-support' );
	__( 'Its answers', 'evo-support' );
	__( 'Key refused', 'evo-support' );
	__( 'Out of credit', 'evo-support' );
	__( 'Rate limit', 'evo-support' );
	__( 'Provider down', 'evo-support' );
	__( 'Model missing', 'evo-support' );
	__( 'Declined to answer', 'evo-support' );
	__( 'No answer', 'evo-support' );
	__( 'Request refused', 'evo-support' );
	/* translators: %s: how many seconds */
	_n( '%s second', '%s seconds', 1, 'evo-support' );
	/* translators: %s: how many minutes */
	_n( '%s minute', '%s minutes', 1, 'evo-support' );
	_x( 'the second try', 'An answer of an assistant came on', 'evo-support' );
	_x( 'the third try', 'An answer of an assistant came on', 'evo-support' );
	_x( 'the fourth try', 'An answer of an assistant came on', 'evo-support' );
	/* translators: %s: which try, such as 2 */
	_x( 'try %s', 'An answer of an assistant came on', 'evo-support' );
	_x( 'two tries', 'A provider of AI models was asked', 'evo-support' );
	_x( 'three tries', 'A provider of AI models was asked', 'evo-support' );
	_x( 'four tries', 'A provider of AI models was asked', 'evo-support' );
	/* translators: %s: how many tries */
	_n( '%s try', '%s tries', 1, 'evo-support' );
	/* translators: 1: the name of a provider of AI models, 2: what it said */
	_x( '%1$s said: %2$s', 'A provider, what it said', 'evo-support' );
	/* translators: %s: the name of a provider of AI models */
	_x( '%s asked to wait.', 'A provider of AI models', 'evo-support' );
	/* translators: %s: the name of a provider of AI models */
	_x( '%s did not answer at first.', 'A provider of AI models', 'evo-support' );
	/* translators: 1: how long it waited, such as 5 seconds, 2: which try, such as try 2 */
	_x( 'Answered after %1$s, on %2$s.', 'A wait, a try', 'evo-support' );
	/* translators: 1: the name of a provider of AI models, 2: how long, such as 5 seconds, 3: how many tries, such as 3 tries */
	_x( '%1$s did not answer for %2$s, after %3$s.', 'A provider, a wait, its tries', 'evo-support' );
	/* translators: %s: the name of a provider of AI models */
	_x( '%s did not answer.', 'A provider of AI models', 'evo-support' );
	/* translators: 1: the name of a provider of AI models, 2: how many tries, such as 3 tries */
	_x( '%1$s asked to wait, and still did after %2$s.', 'A provider, its tries', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'The chat went to %s, who was online.', 'A team member', 'evo-support' );
	/* translators: %s: the names of team members */
	_x( 'The chat went to %s, who were away, and they got its email.', 'Team members', 'evo-support' );
	/* translators: %s: the names of team members */
	_x( 'The chat went to %s, who were away.', 'Team members', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'The chat went to %s, who was away and got its email.', 'A team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'The chat went to %s, who was away.', 'A team member', 'evo-support' );
	__( 'Errors', 'evo-support' );
	__( 'What the provider answered when it did not answer. The team is told at once in the chat, and visitors never read why.', 'evo-support' );
	__( 'What the provider answered', 'evo-support' );
	__( 'None. Each time the provider does not answer, it shows here.', 'evo-support' );
	__( 'Try a question', 'evo-support' );
	__( 'Ask as a visitor of one of your websites would, and see which department and knowledge base answer', 'evo-support' );
	__( 'Ask as a visitor of one of your websites would, and see which department and knowledge base answer, in this knowledge base alone', 'evo-support' );
	__( 'As a visitor of', 'evo-support' );
	_x( 'in', 'Try a question: in a department', 'evo-support' );
	__( 'its one department', 'evo-support' );
	__( 'when a visitor picks Something else, as the website starts there', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'where every chat of %s starts', 'A website', 'evo-support' );
	_x( 'Try', 'Sample questions', 'evo-support' );
	_x( 'moved to', 'Try a question: the chat moved to a department', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s answers from', 'Try a question: an assistant, then a knowledge base', 'evo-support' );
	/* translators: 1: the name of a department, 2: the names of its members */
	_x( '%1$s has no assistant, so the chat goes straight to %2$s, and nothing answers by itself.', 'Try a question: a department, its members', 'evo-support' );
	/* translators: 1: the name of a knowledge base, 2: the address of a website */
	_x( '%1$s would answer it, and no department of %2$s uses it. The assistant says it has nothing on that here, and offers the team.', 'Try a question: a knowledge base, a website', 'evo-support' );
	__( 'Hi, ask us anything. We are happy to help.', 'evo-support' );
	__( 'We are back {time}. Write to us and we answer then, by email if you have left.', 'evo-support' );
	__( 'Nothing, the chat starts at once', 'evo-support' );
	/* translators: %d: how many more questions */
	_n( 'Their name and email and %d more question, asked once', 'Their name and email and %d more questions, asked once', 1, 'evo-support' );
	__( 'Their name and email, asked once, then remembered', 'evo-support' );
	/* translators: %d: how many more questions */
	_n( 'Their name and email and %d more question', 'Their name and email and %d more questions', 1, 'evo-support' );
	__( 'Their name and email', 'evo-support' );
	/* translators: %s: what is asked, such as Their name and email */
	_x( '%s, outside office hours', 'What Before a chat asks, then when', 'evo-support' );
	/* translators: %s: what is asked, such as Their name and email */
	_x( '%s, before every chat', 'What Before a chat asks, then when', 'evo-support' );
	__( 'As visitors see it on your pages, before they open it.', 'evo-support' );
	__( 'Look', 'evo-support' );
	__( 'The site default. Every website uses it until it sets its own.', 'evo-support' );
	__( 'The button, the chat header and the messages of the visitor.', 'evo-support' );
	__( 'Button icon', 'evo-support' );
	__( 'Icon', 'evo-support' );
	__( 'On the button that opens the chat.', 'evo-support' );
	/* translators: %s: the icon chosen, such as Chat or Headset */
	__( 'Icon of the button, now %s', 'evo-support' );
	__( 'Icon of the button', 'evo-support' );
	__( 'Corner', 'evo-support' );
	__( 'Bottom right', 'evo-support' );
	__( 'Bottom left', 'evo-support' );
	__( 'Shown beside the button, and first in the chat.', 'evo-support' );
	__( 'Shown first in the chat.', 'evo-support' );
	__( 'Card beside the button', 'evo-support' );
	__( 'The welcome line with the faces of the team, beside the button until the visitor opens the chat or closes the card. Each website may set its own.', 'evo-support' );
	__( 'The welcome line with the faces of the team, beside the button until the visitor opens the chat or closes the card.', 'evo-support' );
	__( 'Colour scheme', 'evo-support' );
	__( 'Of the chat and the card beside the button.', 'evo-support' );
	__( 'Font', 'evo-support' );
	__( 'Of the chat, the card beside the button and invitations.', 'evo-support' );
	__( 'Chat window', 'evo-support' );
	__( 'Buttons in the chat header, on computers. On phones the chat fills the screen already.', 'evo-support' );
	__( 'Fill the window', 'evo-support' );
	__( 'Visitors make the chat fill the browser window, and bring it back to its corner. Each website switches it on or off of its own.', 'evo-support' );
	__( 'Visitors make the chat fill the browser window, and bring it back to its corner.', 'evo-support' );
	__( 'Open in a new window', 'evo-support' );
	/* translators: %s: the address of this site */
	_x( 'Visitors move the chat to a small window of its own, to keep it beside the pages they read. On %s alone, as the visitors of other websites are known on their own pages.', 'This site', 'evo-support' );
	__( 'Visitors move the chat to a small window of its own, to keep it beside the pages they read.', 'evo-support' );
	__( 'Starting a chat', 'evo-support' );
	__( 'Shows on', 'evo-support' );
	__( 'Every page', 'evo-support' );
	__( 'Every page but some', 'evo-support' );
	__( 'You pick the ones to leave out', 'evo-support' );
	__( 'Only for signed-in visitors', 'evo-support' );
	__( 'Left out', 'evo-support' );
	__( 'One address on each line, such as /checkout, or /checkout/* for it and every page under it. The chat does not show on those pages.', 'evo-support' );
	__( 'Before the first message', 'evo-support' );
	__( 'Edit in Forms, Before a chat', 'evo-support' );
	__( 'When a chat closes', 'evo-support' );
	__( 'Ask for a rating', 'evo-support' );
	__( 'Good or not good, with a line of their own if they like. In the chat, and in the last email to a visitor who left. The team sees it in the chat and beside the visitor.', 'evo-support' );
	__( 'Good or not good, with a line of their own if they like. In the chat, and in the last email once it is on in Notifications. The team sees it in the chat and beside the visitor.', 'evo-support' );
	__( 'A message after it closed', 'evo-support' );
	__( 'Opens the same chat again', 'evo-support' );
	__( 'With its history, for as long as you choose below', 'evo-support' );
	__( 'Starts a new chat', 'evo-support' );
	__( 'The closed one stays in the visitor history', 'evo-support' );
	__( 'Opens it again for', 'evo-support' );
	__( 'After that, a message starts a new chat, with the closed one in its history.', 'evo-support' );
	__( '1 day after it closed', 'evo-support' );
	__( '3 days after it closed', 'evo-support' );
	__( '7 days after it closed', 'evo-support' );
	__( '14 days after it closed', 'evo-support' );
	__( '30 days after it closed', 'evo-support' );
	__( 'Always', 'evo-support' );
	__( 'An opened chat goes to', 'evo-support' );
	__( 'The team member who had it', 'evo-support' );
	__( 'Or the whole team while they are away', 'evo-support' );
	__( 'The whole team, unassigned', 'evo-support' );
	/* translators: %s: the names of websites */
	_n( 'and the welcome line of %s', 'and the welcome lines of %s', 1, 'evo-support' );
	/* translators: %s: the names of websites */
	_n( 'The welcome line of %s is its own', 'The welcome lines of %s are their own', 1, 'evo-support' );
	__( 'On each website', 'evo-support' );
	__( 'As it shows now', 'evo-support' );
	__( 'Who answers chats. In wp-admin a support agent sees the inbox and the articles, the media library and their own profile. Each member sets their own name, photo and notifications in', 'evo-support' );
	__( 'Add a team member', 'evo-support' );
	__( 'Change role', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Remove %s from the team?', 'A team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s stops getting chats. Their WordPress account stays.', 'A team member', 'evo-support' );
	__( 'Removed from the team', 'evo-support' );
	__( 'When the team is away', 'evo-support' );
	__( 'Away is when nobody of its department has the inbox open and online.', 'evo-support' );
	__( 'Away is when nobody has the inbox open and online.', 'evo-support' );
	__( 'Visitors get', 'evo-support' );
	__( 'The default of every department', 'evo-support' );
	__( 'Needs the AI assistant on', 'evo-support' );
	__( 'Office hours', 'evo-support' );
	__( 'The default for every department. Outside these hours the chat says when the team is back.', 'evo-support' );
	__( 'Outside these hours the chat says when the team is back, and works as it does when the team is away.', 'evo-support' );
	__( 'Use office hours', 'evo-support' );
	__( 'When off, the team is away only while nobody is online.', 'evo-support' );
	__( 'Their own hours still apply.', 'evo-support' );
	__( 'Hours', 'evo-support' );
	/* translators: %s: a time zone, such as Europe/Kyiv */
	_x( 'In the time zone of the site, %s. Visitors see them in their own.', 'Office hours: the time zone', 'evo-support' );
	__( 'Outside them, the chat says', 'evo-support' );
	__( 'The time is filled in for each visitor.', 'evo-support' );
	/* translators: %s: the line of office hours a visitor reads */
	_x( 'Seen now as: %s', 'Office hours: the line as a visitor reads it', 'evo-support' );
	__( 'Online outside the hours', 'evo-support' );
	__( 'A member who goes online at 21:00 still answers. When off, the chat shows the team as away until the hours start.', 'evo-support' );
	__( 'A chat nobody picks up', 'evo-support' );
	__( 'While the members online are online by phone alone, the visitor is asked for an email after this long, as when the team is away.', 'evo-support' );
	_x( 'minutes', 'A chat nobody picks up', 'evo-support' );
	__( 'Invited. They get an email to set their password.', 'evo-support' );
	__( 'Added to the team', 'evo-support' );
	__( 'Add to the team', 'evo-support' );
	__( 'Who', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'Nobody here has %s yet. Invite them as a support agent, and they get an email to set their password.', 'Add a team member: an email', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'Nobody here has %s, and you cannot make accounts on this site. Add someone who has an account here.', 'Add a team member: an email, without create_users', 'evo-support' );
	__( 'Their role', 'evo-support' );
	__( 'Support agent', 'evo-support' );
	__( 'Sees the inbox and the articles, the media library and their own profile', 'evo-support' );
	/* translators: %s: the name of a WordPress role, such as Editor */
	_x( 'Keeps their role, %s', 'Add a team member: their WordPress role', 'evo-support' );
	__( 'Keeps their role', 'evo-support' );
	__( 'And answers chats too', 'evo-support' );
	__( 'Role changed', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Change the role of %s', 'A team member', 'evo-support' );
	__( 'Role', 'evo-support' );
	__( 'In wp-admin a support agent sees the inbox and the articles, the media library and their own profile. Any other role keeps what it may do there, and answers chats too.', 'evo-support' );
	__( 'Off while To visitors who left is off, above.', 'evo-support' );
	__( 'Where each team member starts, in the browser they answer from. Each can change these for themselves in', 'evo-support' );
	__( 'For a new chat and a new message.', 'evo-support' );
	__( 'While the inbox is open in a tab out of sight. Each browser asks once.', 'evo-support' );
	__( 'How many chats are waiting for an answer, shown before the title of the page.', 'evo-support' );
	__( 'For visitors', 'evo-support' );
	__( 'Sound of replies', 'evo-support' );
	__( 'A sound plays in the chat when the team replies while the visitor looks elsewhere. Visitors can turn it off at the top of the chat.', 'evo-support' );
	__( 'Emails about tickets', 'evo-support' );
	__( 'Where each team member starts. Each can change these for themselves in', 'evo-support' );
	__( 'New tickets', 'evo-support' );
	__( 'A new ticket while nobody is online.', 'evo-support' );
	__( 'Off for the whole team until To the team when nobody is online is on, below.', 'evo-support' );
	__( 'Given to me', 'evo-support' );
	__( 'When a form, the site or a teammate assigns a ticket to them.', 'evo-support' );
	__( 'Overdue', 'evo-support' );
	__( 'Once, when a ticket passes its answer time. It goes to whoever has the ticket, or to the whole team.', 'evo-support' );
	__( 'Off for the whole team in', 'evo-support' );
	__( 'Settings, Tickets', 'evo-support' );
	__( 'To the team when nobody is online', 'evo-support' );
	__( 'Each new chat, with what the visitor wrote and what the assistant answered.', 'evo-support' );
	__( 'Sent to', 'evo-support' );
	__( 'Separate addresses with commas. Each member may also get it at their own address, in', 'evo-support' );
	__( 'To visitors who left', 'evo-support' );
	__( 'Team replies go to the email the visitor gave. When they answer by email, it comes back into the same chat.', 'evo-support' );
	__( 'Automatic emails to visitors', 'evo-support' );
	__( 'A visitor gets an email when the team replies. Each email below goes only once you turn it on.', 'evo-support' );
	__( 'When a ticket is solved', 'evo-support' );
	__( 'A last email, which also asks for a rating while Ask for a rating is on. It goes when a chat that moved to email closes too. Close, beside Solve, then solves a ticket without it.', 'evo-support' );
	__( 'When a chat becomes a request', 'evo-support' );
	__( 'Tells the visitor the number of the request and that answers come by email. Their chat says so either way.', 'evo-support' );
	__( 'When their request is approved or declined', 'evo-support' );
	__( 'When the team approves or declines what the visitor asked the assistant to do. Their chat says so either way.', 'evo-support' );
	__( 'A reminder while a ticket waits on them', 'evo-support' );
	__( 'Off', 'evo-support' );
	__( 'On', 'evo-support' );
	/* translators: %d: how many days */
	_n( 'After %d day.', 'After %d days.', 1, 'evo-support' );
	__( 'A copy of a form they sent', 'evo-support' );
	__( 'Set on each form, under Emails. Off for a new form.', 'evo-support' );
	__( 'An answer at once to a new email', 'evo-support' );
	__( 'Push', 'evo-support' );
	__( 'Kept on this site, and never shown again.', 'evo-support' );
	__( 'Amazon S3 or a storage like it', 'evo-support' );
	__( 'Storage', 'evo-support' );
	__( 'Where the files of chats are kept when not on this site. Shared by the WordPlus plugins on this site.', 'evo-support' );
	__( 'Files in the chat', 'evo-support' );
	__( 'Pictures and files, both ways. The team may always send them.', 'evo-support' );
	__( 'Visitors may send files', 'evo-support' );
	__( 'When off, visitors see no attach button in the chat.', 'evo-support' );
	__( 'Kinds', 'evo-support' );
	__( 'Pictures', 'evo-support' );
	__( 'JPEG, PNG, WebP, HEIC', 'evo-support' );
	__( 'Documents', 'evo-support' );
	__( 'PDF, Word, Excel, text', 'evo-support' );
	__( 'Any other file', 'evo-support' );
	__( 'ZIP, sound and video', 'evo-support' );
	__( 'Largest file', 'evo-support' );
	/* translators: %s: how many megabytes */
	_x( 'This site takes up to %s MB.', 'The largest upload of the site', 'evo-support' );
	__( 'Where they are kept', 'evo-support' );
	__( 'Kept in', 'evo-support' );
	__( 'This site, in its uploads folder', 'evo-support' );
	__( 'Kept out of the media library', 'evo-support' );
	/* translators: %s: the name of a storage, such as Cloudflare R2 */
	_x( '%s, the storage this site set up', 'A storage, as Cloudflare R2', 'evo-support' );
	__( 'Shared by the WordPlus plugins on this site', 'evo-support' );
	__( 'A storage of your own, such as Cloudflare R2', 'evo-support' );
	__( 'Set one up in Storage settings first', 'evo-support' );
	__( 'Storage settings', 'evo-support' );
	__( 'Files of closed chats', 'evo-support' );
	__( 'Kept with the chat', 'evo-support' );
	__( 'Deleted after a year', 'evo-support' );
	__( 'Deleted after 90 days', 'evo-support' );
	__( 'Only the team', 'evo-support' );
	__( 'Every member', 'evo-support' );
	__( 'Video', 'evo-support' );
	_x( 'Rose', 'A colour', 'evo-support' );
	_x( 'Orange', 'A colour', 'evo-support' );
	_x( 'Ochre', 'A colour', 'evo-support' );
	_x( 'Olive', 'A colour', 'evo-support' );
	_x( 'Cyan', 'A colour', 'evo-support' );
	_x( 'Indigo', 'A colour', 'evo-support' );
	_x( 'Plum', 'A colour', 'evo-support' );
	_x( 'Slate', 'A colour', 'evo-support' );
	_x( 'Monday', 'A day', 'evo-support' );
	_x( 'Tuesday', 'A day', 'evo-support' );
	_x( 'Wednesday', 'A day', 'evo-support' );
	_x( 'Thursday', 'A day', 'evo-support' );
	_x( 'Friday', 'A day', 'evo-support' );
	_x( 'Saturday', 'A day', 'evo-support' );
	_x( 'Sunday', 'A day', 'evo-support' );
	__( 'Closed every day', 'evo-support' );
	/* translators: 1: the first day, 2: the last day */
	_x( '%1$s to %2$s', 'Days of office hours', 'evo-support' );
	/* translators: 1: days, such as Monday to Friday, 2: a time, 3: a time */
	_x( '%1$s %2$s to %3$s', 'Office hours: days, from, to', 'evo-support' );
	__( 'The hours of the site', 'evo-support' );
	/* translators: %s: support addresses */
	_n( 'Its address %s then takes Where the website starts chats.', 'Its addresses %s then take Where the website starts chats.', 1, 'evo-support' );
	__( 'That department is gone', 'evo-support' );
	__( 'It was removed. Its closed chats keep its name.', 'evo-support' );
	__( 'Add a department', 'evo-support' );
	__( 'Each has its team, its hours, its assistant and its knowledge bases. A website offers one or several, and its visitors may choose.', 'evo-support' );
	__( 'How a chat finds its department', 'evo-support' );
	__( 'The first that applies, when the chat starts. Its assistant may move it after, at most twice, and the team moves it with Transfer in the inbox.', 'evo-support' );
	__( 'Its website', 'evo-support' );
	__( 'When the website offers one department.', 'evo-support' );
	__( 'The page', 'evo-support' );
	__( 'When a page rule below names one. The visitor is not asked.', 'evo-support' );
	__( 'When the website offers several and Visitors choose is on.', 'evo-support' );
	__( 'Where it starts', 'evo-support' );
	__( 'The department the website starts its chats in.', 'evo-support' );
	__( 'No assistant, straight to its members', 'evo-support' );
	/* translators: %s: the names of websites */
	_x( 'On %s', 'A department: the website that offers it', 'evo-support' );
	__( 'Offer it on a website in Websites', 'evo-support' );
	/* translators: %d: how many chats */
	_n( '%d chat in 30 days', '%d chats in 30 days', 1, 'evo-support' );
	__( 'No chats yet', 'evo-support' );
	__( 'Every chat', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s answers first', 'A department: its assistant', 'evo-support' );
	__( 'Your knowledge base', 'evo-support' );
	__( 'The office hours of the site', 'evo-support' );
	__( 'With one department', 'evo-support' );
	__( 'Visitors are never asked what it is about, and the chat opens as it always did. Every member is told of every chat, and the assistant answers from your whole knowledge base.', 'evo-support' );
	__( 'Add a department when some chats need a team, hours, an assistant or knowledge of their own, such as Repairs for the machines you sell, or Wholesale for cafes. Then a website offers it, and its visitors may choose.', 'evo-support' );
	__( 'What visitors see', 'evo-support' );
	/* translators: %s: the first name of a team member */
	_x( '%s is online', 'The header', 'evo-support' );
	__( 'Away now', 'evo-support' );
	/* translators: %s: the first name of a team member */
	_x( 'Hi, how can we help? I answer right away, and %s is here too.', 'What visitors see, a team member', 'evo-support' );
	__( 'Hi, how can we help?', 'evo-support' );
	__( 'Write a message', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( '%s added. Offer it on a website to have chats come to it.', 'A department', 'evo-support' );
	__( 'Add the department', 'evo-support' );
	__( 'Visitors read it when they choose, and over the chat once they are in it.', 'evo-support' );
	__( 'What it handles', 'evo-support' );
	__( 'The assistants read it to move a chat here. Visitors never see it.', 'evo-support' );
	__( 'Nobody picked, everyone on the team.', 'evo-support' );
	/* translators: %s: the name of a knowledge base */
	_x( 'It starts with the hours of the site and the knowledge base %s. Change them on its page, and offer it on a website to have chats come to it.', 'Add a department: a knowledge base', 'evo-support' );
	/* translators: %s: the start of an address, such as /shop */
	_x( 'An address that starts with %s', 'A page rule', 'evo-support' );
	/* translators: %s: the name of a knowledge base */
	_x( 'A help article of the knowledge base %s', 'A page rule', 'evo-support' );
	/* translators: %s: the name of a category of products */
	_x( 'A product in the category %s', 'A page rule', 'evo-support' );
	__( 'Optional', 'evo-support' );
	__( 'A chat started on these pages starts in their department. The conditions are those of the invitation rules, and on other websites their addresses.', 'evo-support' );
	__( 'Add a page rule', 'evo-support' );
	__( 'Page rules', 'evo-support' );
	__( 'When off, every chat starts where its website says.', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'Remove the rule for %s', 'A department', 'evo-support' );
	__( 'Page rule added', 'evo-support' );
	__( 'An address that starts with', 'evo-support' );
	__( 'Add the rule', 'evo-support' );
	__( 'A chat started on', 'evo-support' );
	__( '/care/', 'evo-support' );
	__( 'Starts in', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'Only on the websites that offer %s. Elsewhere the rule does nothing.', 'A department', 'evo-support' );
	/* translators: %s: the names of departments */
	_x( 'Also answers in %s', 'An assistant: its other departments', 'evo-support' );
	__( 'Answers emails and forms first', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( '%s saved', 'A department', 'evo-support' );
	__( 'the whole team', 'evo-support' );
	/* translators: 1: how many chats, 2: how many of them its assistant answered alone */
	_n( '%1$d chat in 30 days, %2$d of them answered by its assistant alone', '%1$d chats in 30 days, %2$d of them answered by its assistant alone', 1, 'evo-support' );
	__( 'The assistants of other departments read it to move a chat here. Visitors never see it.', 'evo-support' );
	__( 'Of its badge in the inbox. Visitors never see it.', 'evo-support' );
	__( 'Who answers', 'evo-support' );
	__( 'They show on its chats, are told of them, and get them when the assistant hands over. Anyone on the team can still open them.', 'evo-support' );
	__( 'These members', 'evo-support' );
	/* translators: %s: the names of departments */
	_x( 'Also in %s', 'A team member: other departments', 'evo-support' );
	__( 'It answers first in this department. None, chats go straight to its members.', 'evo-support' );
	__( 'No assistant', 'evo-support' );
	__( 'Open the assistant', 'evo-support' );
	__( 'The first words in its chats, before the greeting of its assistant. Empty, the welcome line of the website.', 'evo-support' );
	__( 'What its assistant answers from, and what the Help tab shows in its chats.', 'evo-support' );
	__( 'With more than one, the assistant picks by the question, and asks when it cannot tell. Nothing outside these is used.', 'evo-support' );
	__( 'Knowledge bases and what each covers', 'evo-support' );
	__( 'While nobody answers', 'evo-support' );
	__( 'While none of its members is online, or outside its hours', 'evo-support' );
	__( 'Needs an assistant in this department', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s does not answer here while the team is away', 'A department: its assistant', 'evo-support' );
	__( 'Who is told', 'evo-support' );
	__( 'While none of its members is online', 'evo-support' );
	__( 'Tell the whole team', 'evo-support' );
	__( 'Anyone online sees the chat and may take it, and it shows in their count.', 'evo-support' );
	/* translators: %s: the names of team members */
	_x( 'Tell nobody else, the chat waits for %s', 'A department: its members', 'evo-support' );
	__( 'They get its email and push, and find it in the inbox when they are back.', 'evo-support' );
	__( 'Offered on', 'evo-support' );
	__( 'A website says which departments it offers, on its own page.', 'evo-support' );
	/* translators: %s: the names of other departments */
	_x( 'Visitors choose, beside %s', 'A website: other departments', 'evo-support' );
	__( 'Its chats start here when they do not.', 'evo-support' );
	__( 'All its chats come here.', 'evo-support' );
	__( 'Offered on no website yet.', 'evo-support' );
	__( 'Page rule', 'evo-support' );
	/* translators: %s: a page rule, such as An address that starts with /shop */
	_x( '%s, starts here', 'A page rule', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'Remove %s', 'A department', 'evo-support' );
	__( 'Its websites stop offering it. Its open chats move to the department you pick, and closed ones keep its name.', 'evo-support' );
	__( 'Open chats go to', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'Remove %s?', 'A department', 'evo-support' );
	__( 'Its websites stop offering it. Its open chats move, and closed ones keep its name.', 'evo-support' );
	__( 'Remove the department', 'evo-support' );
	/* translators: %s: a time zone, such as Europe/Kyiv */
	_x( '%s, the time zone of the site', 'Office hours: the time zone', 'evo-support' );
	__( 'Shown to visitors in their own time', 'evo-support' );
	__( 'The site keeps no office hours', 'evo-support' );
	__( 'Change in Settings, Team', 'evo-support' );
	/* translators: %s: a time zone, such as Europe/Kyiv */
	_x( 'Shown to visitors in their own time, in the time zone of the site, %s', 'A department: its hours', 'evo-support' );
	__( 'These hours', 'evo-support' );
	__( 'It answers whenever one of its members is online', 'evo-support' );
	__( 'Its own hours', 'evo-support' );
	__( 'The time is filled in for each visitor', 'evo-support' );
	__( 'On: a member online outside the hours still answers', 'evo-support' );
	__( 'Off: the chat shows the team as away until the hours start', 'evo-support' );
	__( 'its own', 'evo-support' );
	__( 'the site default', 'evo-support' );
	_x( 'Normal', 'A priority of a ticket', 'evo-support' );
	_x( 'High', 'A priority of a ticket', 'evo-support' );
	_x( 'Urgent', 'A priority of a ticket', 'evo-support' );
	__( 'For the tickets in this department, from emails, forms and chats', 'evo-support' );
	__( 'Answer times', 'evo-support' );
	__( 'A ticket moved here takes these times from then on, and the time it already waited counts', 'evo-support' );
	/* translators: 1: a priority, such as High, 2: the name of a department */
	_x( '%1$s, in %2$s', 'An answer time: the priority, the department', 'evo-support' );
	__( 'Count answer times', 'evo-support' );
	__( 'When off, its tickets have no time to be answered by', 'evo-support' );
	__( 'Count only its office hours', 'evo-support' );
	__( 'Defaults of every department', 'evo-support' );
	__( 'Set once, each department may set its own.', 'evo-support' );
	__( 'Settings, Team', 'evo-support' );
	__( 'Hi {first name}, thank you for your email to {website}. It is request {number}, and the team answers within {answer time}.', 'evo-support' );
	__( 'Hi {first name}, thank you for your email. It is request {number}, and the team answers within {answer time}.', 'evo-support' );
	/* translators: %s: how many emails */
	_n( 'The %s email already in the mailbox stays as it is.', 'The %s emails already in the mailbox stay as they are.', 1, 'evo-support' );
	__( 'The emails already in the mailbox stay as they are.', 'evo-support' );
	/* translators: %s: how many emails */
	_n( 'The %s already there stays as it is.', 'The %s already there stay as they are.', 1, 'evo-support' );
	__( 'Those already there stay as they are.', 'evo-support' );
	__( 'Sent. Waiting for it to come back to the mailbox…', 'evo-support' );
	/* translators: %d: how many seconds */
	_n( 'Sent and back in the mailbox in %d second. It passed the sender checks of your domain.', 'Sent and back in the mailbox in %d seconds. It passed the sender checks of your domain.', 1, 'evo-support' );
	/* translators: %d: how many seconds */
	_n( 'Sent and back in the mailbox in %d second.', 'Sent and back in the mailbox in %d seconds.', 1, 'evo-support' );
	__( 'It did not come back in 3 minutes.', 'evo-support' );
	/* translators: %s: the reply address with a chat added */
	_x( 'Answers ask to be replied to here, with the conversation added, as %s.', 'The reply address with a chat added', 'evo-support' );
	/* translators: %s: an email address or a domain */
	_x( '%s is not blocked any more.', 'An address or a domain', 'evo-support' );
	/* translators: %s: an email address */
	_x( '%s is a trusted form now.', 'An address', 'evo-support' );
	/* translators: %s: an email address */
	_x( '%s is not a trusted form any more.', 'An address', 'evo-support' );
	/* translators: %s: the subject of a request */
	_x( 'Re: %s', 'The subject of an email about a request', 'evo-support' );
	__( 'The burr of my C2 wobbles after cleaning', 'evo-support' );
	__( 'Their own subject, so a mail app keeps the emails together.', 'evo-support' );
	__( 'Answer each new email at once', 'evo-support' );
	__( 'Never to an automatic email or a list, and once a day to a sender.', 'evo-support' );
	__( 'Its words', 'evo-support' );
	__( '{first name}, {number}, {answer time} and {website} are filled in.', 'evo-support' );
	__( '{first name}, {number} and {answer time} are filled in.', 'evo-support' );
	__( 'Replies to the emails of your chats always come in. These are the emails that start something new.', 'evo-support' );
	__( 'Each new email opens a ticket from its sender, with its subject and its files. It is answered by email from the inbox.', 'evo-support' );
	__( 'What stays in the mailbox', 'evo-support' );
	__( 'What is left out', 'evo-support' );
	__( 'Newsletters and mailing lists, automatic replies, and what your mail service put in spam, as only the inbox is read.', 'evo-support' );
	__( 'Newsletters and mailing lists, and automatic replies.', 'evo-support' );
	__( 'How the answers of the team look to people who wrote by email.', 'evo-support' );
	__( 'The name of the member and your support address. Your mail must be allowed to send as it', 'evo-support' );
	/* translators: %s: the support address before its @ */
	_x( 'The sender of this site, with replies asked to %s', 'The support address before its @', 'evo-support' );
	__( 'Save the new address to test it.', 'evo-support' );
	__( 'We got your email', 'evo-support' );
	__( 'An answer at once to each new email, before the team writes.', 'evo-support' );
	__( 'Shared by every address', 'evo-support' );
	__( 'Set once, for all of them. The page of each address holds the rest.', 'evo-support' );
	__( 'Mail provider', 'evo-support' );
	__( 'For addresses posted by your provider. One route and one signing key for all of them.', 'evo-support' );
	__( 'Spam and blocked senders', 'evo-support' );
	__( 'What is held waits in the Spam folder of the inbox, where the team can read it and open a ticket from it. Nothing is sent to another service to check it.', 'evo-support' );
	__( 'Hold what your mail service marks as spam', 'evo-support' );
	__( 'By the headers it adds, and every email it put in the Junk folder of the mailbox, which is read too. You can read each one in Spam and let it through.', 'evo-support' );
	__( 'Hold emails that fail the sender check', 'evo-support' );
	__( 'Their own domain says they did not come from it (DMARC).', 'evo-support' );
	__( 'New tickets from one address', 'evo-support' );
	__( 'an hour at most, the rest held', 'evo-support' );
	__( 'Delete spam after', 'evo-support' );
	__( 'Each held email and each form sending held as spam is deleted with its files once it is this old, and each chat or ticket marked as spam this long ago. A year lets you look back for one that was no spam.', 'evo-support' );
	_x( 'days', 'Delete spam after so many days', 'evo-support' );
	__( 'Their emails go to spam at once. Block an address or a whole domain from a held email.', 'evo-support' );
	__( 'Blocked senders', 'evo-support' );
	_x( 'Remove', 'A blocked sender', 'evo-support' );
	/* translators: 1: the name of a team member, 2: a day */
	_x( 'Blocked by %1$s, %2$s', 'A team member, a day', 'evo-support' );
	/* translators: %s: a day */
	_x( 'Blocked %s', 'A day', 'evo-support' );
	__( 'Nobody is blocked.', 'evo-support' );
	__( 'Trusted forms', 'evo-support' );
	__( 'Contact forms of other websites send from their own address and name the customer in Reply-To. A form trusted here gets the automatic reply and the AI fast reply for the people it sends for, when its email passes the sender check of its domain (DMARC). Its emails are still checked for spam.', 'evo-support' );
	_x( 'Remove', 'A trusted form', 'evo-support' );
	/* translators: 1: the name of a team member, 2: a day */
	_x( 'Trusted by %1$s, %2$s', 'A team member, a day', 'evo-support' );
	/* translators: %s: a day */
	_x( 'Trusted %s', 'A day', 'evo-support' );
	__( 'The address a form sends from', 'evo-support' );
	_x( 'Add', 'A trusted form', 'evo-support' );
	_x( 'Asked', 'Before a chat: when it is asked', 'evo-support' );
	__( 'Outside office hours asks the fewest people. Asking before every chat gives fewer chats.', 'evo-support' );
	_x( 'Never', 'Before a chat: when it is asked', 'evo-support' );
	_x( 'Outside hours', 'Before a chat: when it is asked, outside office hours', 'evo-support' );
	_x( 'Always', 'Before a chat: when it is asked', 'evo-support' );
	__( 'Skip what is known', 'evo-support' );
	__( 'A signed in customer, or a guest who gave a name and email before, goes straight to what else it asks', 'evo-support' );
	__( 'Files and page breaks are not offered here: files go in the chat itself, and it is one step.', 'evo-support' );
	__( 'The chat', 'evo-support' );
	__( 'Asked as the chat opens', 'evo-support' );
	__( 'Start the chat', 'evo-support' );
	__( 'A tab of the chat panel', 'evo-support' );
	__( 'On the websites and for the departments it has under Where, beside Chat and Help', 'evo-support' );
	__( 'Asked before every chat', 'evo-support' );
	__( 'Asked before a chat outside office hours', 'evo-support' );
	__( 'Not asked, the chat starts at once', 'evo-support' );
	__( 'Blocked words', 'evo-support' );
	__( 'Of every form whose spam checks blocked words', 'evo-support' );
	__( 'Words and phrases', 'evo-support' );
	__( 'One a line. A sending with one of them in an answer, in any case, is held as spam.', 'evo-support' );
	_x( 'free money', 'An example of a blocked word of the forms', 'evo-support' );
	__( 'The forms builder needs the WordPlus SDK with its part Forms. Update the plugin to its latest version.', 'evo-support' );
	__( 'Opening the forms', 'evo-support' );
	__( 'Replies already sent keep this name and photo, so visitors never read who wrote them. New replies go as the default where the chat is, or as the member.', 'evo-support' );
	__( 'Names the team replies to visitors as, in place of their own profile: one shared by several, as Support, or a different name on another website. Visitors read the identity, never who is behind it, and the team reads both.', 'evo-support' );
	__( 'Each member replies as themselves', 'evo-support' );
	__( 'With their name and photo from Your profile. Add an identity for a name several members share, or for a website or department that should not show who answers.', 'evo-support' );
	__( 'Members of their own', 'evo-support' );
	__( 'Names members made in Your profile, each for themselves alone.', 'evo-support' );
	__( 'What the assistants answer from. A public one is for visitors too, a private one only for the assistants and the team', 'evo-support' );
	_x( 'Edit', 'A knowledge base', 'evo-support' );
	__( 'Only the assistants and the team', 'evo-support' );
	__( 'Only the assistants and the team. Nothing of it is shown to visitors', 'evo-support' );
	__( 'The assistants answer from a knowledge base. What is the first one for?', 'evo-support' );
	__( 'What the first knowledge base is for', 'evo-support' );
	__( 'Public, a help center', 'evo-support' );
	__( 'Articles for visitors on this site and in the Help tab of the chat. The assistants answer from it too', 'evo-support' );
	__( 'Private, for the assistants and the team', 'evo-support' );
	__( 'Pages, files, other websites or answers you write. Nothing of it is shown to visitors', 'evo-support' );
	__( 'Not sure? Start private, and make it public when it is ready', 'evo-support' );
	__( 'Articles', 'evo-support' );
	_x( 'AR', 'The tag of the source Articles written here', 'evo-support' );
	/* translators: %d: how many articles */
	_n( '%d article is kept from before', '%d articles are kept from before', 1, 'evo-support' );
	__( 'No knowledge base uses articles, so Articles and Categories are out of the menu, the help center is off, and visitors cannot open them. Nothing was deleted', 'evo-support' );
	__( 'Use them in a knowledge base', 'evo-support' );
	__( 'Not in any knowledge base', 'evo-support' );
	__( 'Read, but nothing answers from them until they are in a knowledge base', 'evo-support' );
	__( 'In no knowledge base', 'evo-support' );
	/* translators: %s: the title of a source */
	_x( 'Remove %s?', 'A source in no knowledge base', 'evo-support' );
	__( 'What was read of it goes. Nothing on your site is deleted.', 'evo-support' );
	/* translators: %s: the title of a source */
	_x( 'Add %s to a knowledge base', 'A source', 'evo-support' );
	__( 'Help center', 'evo-support' );
	__( 'The pages of the public knowledge bases that have articles, on this site in its theme', 'evo-support' );
	__( 'The first page lists each public knowledge base that has articles', 'evo-support' );
	__( 'Lead line', 'evo-support' );
	__( 'Under Help, at the top of the help center', 'evo-support' );
	/* translators: %s: the name of the site */
	__( 'Guides and answers from the %s team.', 'evo-support' );
	__( 'Search hint', 'evo-support' );
	__( 'In the search field, until a visitor types', 'evo-support' );
	__( 'Search help', 'evo-support' );
	__( 'Articles are back. Articles and Categories are in the menu again', 'evo-support' );
	__( 'Use the articles in a knowledge base', 'evo-support' );
	__( 'Use them', 'evo-support' );
	__( 'Each gets the source Articles written here. In a public one they make its help center, in a private one they stay private', 'evo-support' );
	__( 'Needs you', 'evo-support' );
	/* translators: %s: the account signed in at the MCP server */
	_x( 'OAuth, signed in as %s', 'An MCP server', 'evo-support' );
	__( 'OAuth, signed in', 'evo-support' );
	__( 'OAuth, not signed in', 'evo-support' );
	/* translators: %s: the last characters of the token */
	_x( 'Bearer token ••••%s', 'An MCP server', 'evo-support' );
	/* translators: 1: the name of an HTTP header, 2: the last characters of its value */
	_x( 'Header %1$s ••••%2$s', 'An MCP server', 'evo-support' );
	__( 'No sign in', 'evo-support' );
	/* translators: 1: how many tools are on, 2: how many tools there are */
	_n( '%1$s of %2$s tool on', '%1$s of %2$s tools on', 1, 'evo-support' );
	/* translators: 1: how many tools are on, such as 3 of 5 tools on, 2: a time */
	_x( '%1$s, tried again at %2$s', 'An MCP server', 'evo-support' );
	/* translators: 1: how many tools are on, such as 3 of 5 tools on, 2: how many are paused */
	_n( '%1$s, %2$s paused as changed', '%1$s, %2$s paused as changed', 1, 'evo-support' );
	/* translators: 1: how many tools are on, such as 3 of 5 tools on, 2: how many of them need approval */
	_n( '%1$s, %2$s of them for the team to approve', '%1$s, %2$s of them for the team to approve', 1, 'evo-support' );
	/* translators: 1: how many requests, 2: how many were approved */
	_n( '%1$s request, %2$s approved', '%1$s requests, %2$s approved', 1, 'evo-support' );
	/* translators: %s: how many calls */
	_x( '%s failed', 'Calls this month', 'evo-support' );
	__( 'None failed', 'evo-support' );
	__( 'That server is gone', 'evo-support' );
	__( 'All MCP servers', 'evo-support' );
	__( 'It was removed. The calls it made stay in their chats.', 'evo-support' );
	__( 'Add a server', 'evo-support' );
	/* translators: 1: how many calls failed, 2: how many of them, 3: the name of an MCP server */
	_n( '%1$s call failed, %2$s of them to %3$s.', '%1$s calls failed, %2$s of them to %3$s.', 1, 'evo-support' );
	/* translators: %s: how many calls */
	_n( '%s call failed.', '%s calls failed.', 1, 'evo-support' );
	/* translators: %s: the name of an MCP server */
	_x( '%s needs you', 'An MCP server', 'evo-support' );
	__( 'Sign in', 'evo-support' );
	__( 'Its sign in ended, so its tools left the assistants until you sign in again.', 'evo-support' );
	__( 'It is not signed in yet, so its tools wait until you sign in.', 'evo-support' );
	/* translators: 1: the name of a tool, 2: the names of the assistants that use the server */
	_x( 'The server changed its tool %1$s since you turned it on. It is paused until you check it, and %2$s goes on with the other tools.', 'An MCP server', 'evo-support' );
	__( 'the assistant', 'evo-support' );
	__( 'Services your assistants may use beside the knowledge bases: a booking system, a repair desk, a search of manuals. Evo Support connects to them from this site and calls a tool only when an assistant needs it.', 'evo-support' );
	__( 'No servers yet', 'evo-support' );
	__( 'Add the address of a server and its tools come in off, for you to turn on.', 'evo-support' );
	/* translators: %s: how many calls */
	_n( '%s call', '%s calls', 1, 'evo-support' );
	__( 'On your network', 'evo-support' );
	_x( 'for', 'An MCP server, for its assistants', 'evo-support' );
	__( 'How assistants use them', 'evo-support' );
	__( 'Off until you turn them on', 'evo-support' );
	__( 'Each tool of a server is off at first. On the page of the server you turn it on as a lookup that runs by itself, or as a change the team approves in the inbox. Then each assistant picks its own tools, on its page.', 'evo-support' );
	__( 'Called from this site', 'evo-support' );
	/* translators: %s: the address of this site */
	_x( 'Evo Support connects to each server from %s. Tokens stay sealed on this site and go to their server alone, and servers on your own network work too.', 'The address of this site', 'evo-support' );
	__( 'Every call is kept', 'evo-support' );
	__( 'With its chat: what the assistant asked, what the server answered, how long it took and who approved it. The team sees it under the answer in the inbox.', 'evo-support' );
	/* translators: 1: how many calls, such as 12 calls, 2: how many assistants, such as 2 assistants, 3: how many requests and approvals, 4: how many failed */
	_x( '%1$s by %2$s. %3$s %4$s', 'The month of the MCP servers', 'evo-support' );
	/* translators: %s: how many assistants */
	_n( '%s assistant', '%s assistants', 1, 'evo-support' );
	/* translators: 1: how many requests, 2: how many were approved */
	_n( '%1$s request for the team, %2$s of them approved.', '%1$s requests for the team, %2$s of them approved.', 1, 'evo-support' );
	__( 'Usage of each assistant', 'evo-support' );
	__( 'the service', 'evo-support' );
	__( 'The server could not be reached.', 'evo-support' );
	/* translators: %s: the address of an MCP server */
	_x( 'Reaching %s', 'Connecting to an MCP server', 'evo-support' );
	/* translators: %s: the address of an MCP server */
	_x( 'Signing in at %s', 'Connecting to an MCP server', 'evo-support' );
	__( 'Reading its tools', 'evo-support' );
	__( 'Connect', 'evo-support' );
	__( 'Turn on its tools', 'evo-support' );
	__( 'Add an MCP server', 'evo-support' );
	__( 'The Streamable HTTP address its maker gives, often ending in /mcp. An address on your own network may start with http.', 'evo-support' );
	__( 'As your team reads it in the inbox. Visitors never read it.', 'evo-support' );
	__( 'A public server, such as a search of manuals', 'evo-support' );
	__( 'A token in a header', 'evo-support' );
	__( 'An API key the service gave you, kept sealed on this site', 'evo-support' );
	__( 'OAuth, signing in at the service', 'evo-support' );
	__( 'For a service with accounts, such as a booking system', 'evo-support' );
	/* translators: %s: the address of an MCP server */
	_x( 'Connect opens the sign in of %s in a new tab. You come back here when it is done, and the token renews by itself.', 'A host', 'evo-support' );
	__( 'Header', 'evo-support' );
	__( 'Token', 'evo-support' );
	__( 'Sent as Bearer and the token', 'evo-support' );
	__( 'Client ID', 'evo-support' );
	__( 'Client secret', 'evo-support' );
	/* translators: 1: the name of an MCP server, 2: the version of MCP it speaks, 3: how many milliseconds */
	_x( '%1$s, MCP %2$s, answered in %3$s ms.', 'What an MCP server said of itself', 'evo-support' );
	/* translators: %s: the account signed in at the MCP server */
	_x( 'Signed in as %s.', 'An MCP server', 'evo-support' );
	/* translators: %s: the name of an MCP server */
	_x( 'Connected to %s', 'An MCP server', 'evo-support' );
	/* translators: %s: how many tools */
	_n( '%s tool found, off until you turn it on.', '%s tools found, all off until you turn them on.', 1, 'evo-support' );
	__( 'The site: the email of a signed-in visitor, unproved, so the team approves', 'evo-support' );
	__( 'The site: the email the visitor gave', 'evo-support' );
	__( 'The site: the name of the visitor', 'evo-support' );
	__( 'The site: their WordPress user', 'evo-support' );
	__( 'The site: the number of the chat', 'evo-support' );
	__( 'The site: the language of the visitor', 'evo-support' );
	__( 'the email of a signed-in visitor', 'evo-support' );
	__( 'the email the visitor gave', 'evo-support' );
	__( 'the name of the visitor', 'evo-support' );
	__( 'their WordPress user', 'evo-support' );
	__( 'the number of the chat', 'evo-support' );
	__( 'the language of the visitor', 'evo-support' );
	__( 'Reads', 'evo-support' );
	__( 'Cannot be undone', 'evo-support' );
	__( 'Changes something', 'evo-support' );
	/* translators: %s: the name of an MCP server */
	_x( '%s saved', 'An MCP server', 'evo-support' );
	/* translators: %s: the name of a tool */
	_x( '%s checked', 'A tool of an MCP server', 'evo-support' );
	_x( ', ', 'Between names', 'evo-support' );
	/* translators: %s: the names of the assistants that use the server */
	_x( 'For %s', 'An MCP server, for its assistants', 'evo-support' );
	__( 'For no assistant yet', 'evo-support' );
	/* translators: 1: how many calls, 2: how many of them are requests for the team, 3: the name of a month */
	_n( '%1$s call in %3$s, %2$s of them requests for the team', '%1$s calls in %3$s, %2$s of them requests for the team', 1, 'evo-support' );
	__( 'Testing', 'evo-support' );
	__( 'Test the connection', 'evo-support' );
	__( 'Connection', 'evo-support' );
	__( 'Streamable HTTP. Evo Support keeps its session for an hour between calls.', 'evo-support' );
	__( 'OAuth', 'evo-support' );
	__( 'For a public server alone. Anyone who knows the address may call it too.', 'evo-support' );
	__( 'token', 'evo-support' );
	__( 'Sealed on this site. Nobody sees it again after you save, its last four characters show.', 'evo-support' );
	__( 'Called by', 'evo-support' );
	__( 'The token stays here. Works with Gemini, OpenAI and Anthropic, and with servers on your own network.', 'evo-support' );
	__( 'The AI provider', 'evo-support' );
	__( 'Only for a public server whose tools are lookups, with nothing filled by the site, on OpenAI and Anthropic.', 'evo-support' );
	__( 'This server has tools the team approves.', 'evo-support' );
	__( 'Not offered yet.', 'evo-support' );
	__( 'Off until you turn them on. The model reads each tool as it was when you turned it on: if the server changes it, it is paused until you check it again.', 'evo-support' );
	__( 'Its tools show here once it is connected.', 'evo-support' );
	__( 'Tool, as the server describes it', 'evo-support' );
	__( 'Use', 'evo-support' );
	__( 'Visitors read while it runs', 'evo-support' );
	__( 'Limits', 'evo-support' );
	__( 'Calls in one chat', 'evo-support' );
	__( 'At most, then the assistant answers without this server.', 'evo-support' );
	__( 'and 6 in one answer, for every server together', 'evo-support' );
	__( 'In one chat, at most.', 'evo-support' );
	__( 'Wait for an answer', 'evo-support' );
	__( 'seconds, from 5 to 60. A server that fails 3 times in 5 minutes is paused for 10.', 'evo-support' );
	__( 'A request waits', 'evo-support' );
	__( 'hours, then it is declined by itself and the visitor is told', 'evo-support' );
	__( 'Who approves', 'evo-support' );
	__( 'The members of the department of the chat, and administrators', 'evo-support' );
	/* translators: %s: the names of who approves */
	_x( 'For now: %s.', 'Who approves', 'evo-support' );
	__( 'The chat shows as Your turn for them, with an email.', 'evo-support' );
	__( 'Administrators alone', 'evo-support' );
	__( 'For tools that move money, when members may not.', 'evo-support' );
	/* translators: %s: the name of an MCP server */
	_x( 'Remove %s', 'An MCP server', 'evo-support' );
	__( 'Its tools leave the assistants at once, and a request still waiting is declined. Calls already made stay in their chats. Its token is deleted from this site.', 'evo-support' );
	/* translators: %s: the name of an MCP server */
	_x( 'Remove %s?', 'An MCP server', 'evo-support' );
	__( 'Remove the server', 'evo-support' );
	/* translators: %s: the name of an MCP server */
	_x( '%s removed', 'An MCP server', 'evo-support' );
	/* translators: 1: the name of an MCP server, 2: its version, 3: the version of MCP it speaks */
	_x( '%1$s %2$s, MCP %3$s.', 'What an MCP server said of itself', 'evo-support' );
	/* translators: 1: how many tools, 2: the names of the tools that changed */
	_n( '%1$s tool, %2$s changed since you turned it on and paused until you check it.', '%1$s tools, %2$s changed since you turned them on and paused until you check them.', 1, 'evo-support' );
	/* translators: %s: how many tools */
	_n( '%s tool, none of those you turned on changed since.', '%s tools, none of those you turned on changed since.', 1, 'evo-support' );
	/* translators: %s: the names of new tools */
	_x( '%s is new and stays off until you turn it on.', 'Tools of an MCP server', 'evo-support' );
	/* translators: %s: how many milliseconds */
	_x( 'Answered in %s ms', 'An MCP server', 'evo-support' );
	__( 'Not signed in', 'evo-support' );
	/* translators: %s: the address of an MCP server */
	_x( 'Sign in opens the sign in of %s in a new tab. You come back here when it is done, and the token renews by itself.', 'A host', 'evo-support' );
	__( 'This site signed in as itself, by the client document it serves, so there was no ID or secret to type.', 'evo-support' );
	__( 'This site registered itself with the service, so there was no ID or secret to type.', 'evo-support' );
	__( 'This site signed in with the client ID you gave.', 'evo-support' );
	/* translators: 1: a day, 2: the name of who signed in */
	_x( 'On %1$s, by %2$s.', 'A sign in', 'evo-support' );
	/* translators: %s: a day */
	_x( 'On %s.', 'A sign in', 'evo-support' );
	/* translators: %s: a day */
	_x( 'The token renews by itself, next on %s.', 'A sign in', 'evo-support' );
	/* translators: 1: the account signed in, 2: the address of an MCP server */
	_x( 'Signed in as %1$s at %2$s', 'A sign in', 'evo-support' );
	/* translators: %s: the address of an MCP server */
	_x( 'Signed in at %s', 'A sign in', 'evo-support' );
	__( 'Sign in again', 'evo-support' );
	__( 'Runs by itself', 'evo-support' );
	/* translators: %s: a day */
	_x( 'New since %s', 'A tool of an MCP server', 'evo-support' );
	__( 'Reaches the internet', 'evo-support' );
	__( 'Changed on the server', 'evo-support' );
	__( 'Gone from the server', 'evo-support' );
	/* translators: %s: the name of a tool */
	_x( 'Use of %s', 'A tool of an MCP server', 'evo-support' );
	__( 'Changes something, so never by itself', 'evo-support' );
	__( 'Set from the email of an account, which its owner types unproved, so never by itself', 'evo-support' );
	__( 'Set from what the visitor types, so never by itself', 'evo-support' );
	__( 'It only reads', 'evo-support' );
	__( 'It says nothing of what it does, so it counts as a change until you call it a lookup.', 'evo-support' );
	/* translators: %s: the name of a tool */
	_x( 'Visitors read while %s runs', 'A tool of an MCP server', 'evo-support' );
	__( 'Asking the team', 'evo-support' );
	__( 'Hide values', 'evo-support' );
	__( 'The server describes it so now:', 'evo-support' );
	__( 'Use the new description', 'evo-support' );
	__( 'Remove it from this list', 'evo-support' );
	/* translators: %s: the name of a tool */
	_x( 'The values of %s', 'A tool of an MCP server', 'evo-support' );
	__( 'As the server describes it', 'evo-support' );
	/* translators: %s: the name of a value of a tool */
	_x( '%s set by', 'A value of a tool', 'evo-support' );
	__( 'It takes no values.', 'evo-support' );
	/* translators: 1: the names of values of a tool, 2: where each comes from, such as email from the visitor */
	_x( 'The model never sees %1$s: the site fills %2$s. When the chat has no such value, the tool is not offered there.', 'Values of a tool', 'evo-support' );
	/* translators: 1: the name of a value of a tool, 2: where it comes from, such as the visitor */
	_x( '%1$s from %2$s', 'A value of a tool', 'evo-support' );
	_x( ', and ', 'Between two parts of a list', 'evo-support' );
	__( 'The assistant sets every value from the chat. The team sees each one before approving.', 'evo-support' );
	/* translators: 1: the name of who approved, 2: how long it ran, such as 2 seconds */
	_x( 'Approved by %1$s, ran in %2$s', 'A call of a tool', 'evo-support' );
	/* translators: 1: the name of who declined, 2: why */
	_x( 'Declined by %1$s: %2$s', 'A call of a tool', 'evo-support' );
	/* translators: %s: the name of who declined */
	_x( 'Declined by %s', 'A call of a tool', 'evo-support' );
	/* translators: %s: why it was declined */
	_x( 'Declined by itself: %s', 'A call of a tool: why', 'evo-support' );
	__( 'the visitor', 'evo-support' );
	/* translators: 1: how many hours, 2: the first name of the visitor */
	_n( 'Declined by itself after %1$s hour, %2$s was told by email', 'Declined by itself after %1$s hours, %2$s was told by email', 1, 'evo-support' );
	/* translators: 1: how many hours, 2: the first name of the visitor */
	_n( 'Declined by itself after %1$s hour, %2$s was told', 'Declined by itself after %1$s hours, %2$s was told', 1, 'evo-support' );
	__( 'The visitor cancelled it', 'evo-support' );
	__( 'When', 'evo-support' );
	__( 'What happened', 'evo-support' );
	__( 'Recent calls', 'evo-support' );
	__( 'Each with its chat, where the team sees what was asked and what came back.', 'evo-support' );
	__( 'The recent calls of this server', 'evo-support' );
	__( 'Its calls show here, each with its chat.', 'evo-support' );
	__( 'Older calls', 'evo-support' );
	__( 'Signed in. Its tools came in off, for you to turn on.', 'evo-support' );
	__( 'The sign in was refused at the service.', 'evo-support' );
	__( 'That sign in is no longer open. Start it again from this page.', 'evo-support' );
	__( 'The sign in did not finish. Try it again.', 'evo-support' );
	__( 'A member blocks a visitor from their chat in the inbox. Their messages and calls then stop reaching the team, and they are not told. What they send is held here for administrators, then removed.', 'evo-support' );
	__( 'Search blocked visitors', 'evo-support' );
	__( 'Search visitors', 'evo-support' );
	__( 'No blocked visitor matches.', 'evo-support' );
	__( 'No one is blocked.', 'evo-support' );
	/* translators: %s: the login of the account */
	_x( 'Signed in as %s', 'A blocked visitor, their account', 'evo-support' );
	__( 'Guest', 'evo-support' );
	/* translators: %s: how many messages */
	_n( '%s held', '%s held', 1, 'evo-support' );
	__( 'Nothing held', 'evo-support' );
	__( 'Read held', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Unblock %s?', 'A visitor', 'evo-support' );
	__( 'Their new messages and calls reach the team again. What they sent while blocked stays out of the chat, and is removed with the held messages.', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s is unblocked', 'A visitor', 'evo-support' );
	/* translators: 1: the name of a team member, 2: a day, 3: why */
	_x( 'Blocked by %1$s, %2$s · %3$s', 'A team member, a day, why', 'evo-support' );
	__( 'Blocking', 'evo-support' );
	__( 'Who may block', 'evo-support' );
	__( 'Administrators can unblock anyone, here on this tab.', 'evo-support' );
	__( 'Members who answer chats', 'evo-support' );
	__( 'Each can unblock the visitors they blocked, from the inbox.', 'evo-support' );
	__( 'Administrators only', 'evo-support' );
	__( 'Other members do not see Block in the inbox.', 'evo-support' );
	__( 'Keep held messages', 'evo-support' );
	__( 'Then they are removed for good.', 'evo-support' );
	__( '7 days', 'evo-support' );
	__( '30 days', 'evo-support' );
	__( '90 days', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Held from %s', 'A visitor', 'evo-support' );
	__( 'For administrators alone. Nobody on the team was told of these.', 'evo-support' );
	/* translators: 1: what holds the visitor, 2: the last of it */
	_x( '%1$s and %2$s', 'What holds a blocked visitor, then the last of it', 'evo-support' );
	__( 'Answers the team uses often. Type / in the reply box, or click Saved replies, to put one in and change it before sending. {first name}, {order} and {page} are filled in from the chat.', 'evo-support' );
	__( 'Add a saved reply', 'evo-support' );
	__( 'The whole team', 'evo-support' );
	/* translators: %s: the first name of a team member */
	_x( 'Only %s', 'A saved reply of one member', 'evo-support' );
	/* translators: %s: the title of a saved reply */
	_x( 'Remove the saved reply “%s”?', 'A saved reply', 'evo-support' );
	__( 'The team no longer finds it with /. Chats it was sent in stay as they are.', 'evo-support' );
	__( 'Saved reply removed', 'evo-support' );
	__( 'Every department', 'evo-support' );
	/* translators: %s: how many times */
	_n( 'Used %s time this month', 'Used %s times this month', 1, 'evo-support' );
	__( 'New, not used yet', 'evo-support' );
	__( 'Not used this month', 'evo-support' );
	__( 'Saved reply added', 'evo-support' );
	__( 'Saved reply changed', 'evo-support' );
	__( 'Edit the saved reply', 'evo-support' );
	__( 'Save the reply', 'evo-support' );
	__( 'What the team types after / to find it.', 'evo-support' );
	__( 'Shipping times', 'evo-support' );
	__( 'Text', 'evo-support' );
	_x( 'Put in', 'A saved reply: the parts filled in from the chat', 'evo-support' );
	__( 'Only me', 'evo-support' );
	__( 'In departments', 'evo-support' );
	__( 'A member finds it in other chats too, under Other replies.', 'evo-support' );
	__( 'Departments of the reply', 'evo-support' );
	/* translators: %s: the name of a visitor */
	_x( 'In a chat with %s', 'A saved reply: its preview, the visitor', 'evo-support' );
	__( 'The reply shows here as the visitor gets it.', 'evo-support' );
	__( 'Visitors on the site', 'evo-support' );
	__( 'Who is on the site now, the page they are on, the visit so far and where they came from. Kept on this site. WordPlus Cloud keeps none of it.', 'evo-support' );
	__( 'Show visitors browsing', 'evo-support' );
	__( 'Live in the inbox while someone on the team is online. When off, the inbox shows only visitors in a chat.', 'evo-support' );
	__( 'Who is shown', 'evo-support' );
	__( 'Every visitor', 'evo-support' );
	__( 'The chat then keeps a key in the browser of every visitor from their first page. In the EU and the UK that needs an entry in your cookie banner. The other choice keeps nothing until the visitor opens the chat or agrees.', 'evo-support' );
	__( 'Visitors who agreed in your cookie banner', 'evo-support' );
	__( 'Through the WP Consent API, which most cookie banner plugins speak. A visitor who did not agree is shown once they open the chat', 'evo-support' );
	__( 'No plugin on this site speaks the WP Consent API yet, so no visitor can agree and none is shown. Add a cookie banner plugin that speaks it, or show every visitor.', 'evo-support' );
	__( 'Bots to leave out', 'evo-support' );
	__( 'Known bots, crawlers and browsers run by a program are never shown. For any other bot, add a word from its user agent, one per line, and every browser with it is left out. Not a person in Visitors adds one for you.', 'evo-support' );
	__( 'IP addresses', 'evo-support' );
	__( 'Locations below keeps no addresses, so none is shown or kept.', 'evo-support' );
	/* translators: %d: how many days */
	_n( 'Shown, and kept for %d day', 'Shown, and kept for %d days', 1, 'evo-support' );
	__( 'Then removed, as Locations below says. The country and city stay', 'evo-support' );
	__( 'Shown without the last part', 'evo-support' );
	__( 'Such as 91.64.180.xxx', 'evo-support' );
	__( 'Not shown or kept', 'evo-support' );
	__( 'Only the country and city', 'evo-support' );
	__( 'Visit history', 'evo-support' );
	__( 'The pages each visitor saw, the page they came in on, where they came from, and what they searched in the help center. A shorter time deletes what is older.', 'evo-support' );
	__( 'Kept until you change this', 'evo-support' );
	__( 'Deleted after 30 days', 'evo-support' );
	__( 'Returning customers', 'evo-support' );
	__( 'Welcome back! Anything I can help with today?', 'evo-support' );
	__( 'Invitations to chat', 'evo-support' );
	__( 'A message in the corner of the page, with the photo of whoever invites. The visitor answers it to start a chat, or closes it.', 'evo-support' );
	__( 'Invite by rules', 'evo-support' );
	__( 'While visitors browse, by the rules below. The team can always invite someone by hand from the inbox.', 'evo-support' );
	__( 'At most', 'evo-support' );
	__( 'For each visitor, all rules together.', 'evo-support' );
	__( 'One invitation a visit', 'evo-support' );
	__( 'One a day', 'evo-support' );
	__( 'One a week', 'evo-support' );
	__( 'Pause after a visitor closes one', 'evo-support' );
	__( 'A visitor who closes an invitation gets no other for a week.', 'evo-support' );
	__( 'Text of invitations sent by hand', 'evo-support' );
	__( 'Where the team starts. They can change it for each visitor.', 'evo-support' );
	__( 'Hi! Can I help you with anything?', 'evo-support' );
	__( 'Rules', 'evo-support' );
	__( 'Checked in the browser of the visitor as they move through the site. The first rule that matches invites them.', 'evo-support' );
	__( 'Add a rule', 'evo-support' );
	__( 'No rules yet.', 'evo-support' );
	/* translators: %s: the name of an invitation rule */
	_x( 'Rule “%s” on', 'An invitation rule', 'evo-support' );
	__( 'Rule turned on', 'evo-support' );
	__( 'Rule turned off', 'evo-support' );
	/* translators: %s: the name of an invitation rule */
	_x( 'Remove the rule “%s”?', 'An invitation rule', 'evo-support' );
	__( 'It stops inviting visitors. Its chats stay in the inbox.', 'evo-support' );
	__( 'Rule removed', 'evo-support' );
	__( 'Rule added', 'evo-support' );
	__( 'Rule saved', 'evo-support' );
	__( 'Nobody of the team is online now, so the rules from a team member wait. A member is online while their inbox is open.', 'evo-support' );
	__( 'The assistant is not set up, so the rules from the assistant wait. Set it up in AI assistants.', 'evo-support' );
	__( 'No plugin on this site speaks the WP Consent API yet, so the rules invite only visitors who used the chat before. Add a cookie banner plugin that speaks it, or show every visitor.', 'evo-support' );
	__( 'A visitor who did not agree in your cookie banner is invited by no rule until they agree or use the chat, as the limits of the invitations are kept in their browser.', 'evo-support' );
	__( 'Edit the rule', 'evo-support' );
	__( 'Save the rule', 'evo-support' );
	__( 'When all of these are true', 'evo-support' );
	__( 'Condition', 'evo-support' );
	__( 'Remove this condition', 'evo-support' );
	__( 'For developers and other plugins:', 'evo-support' );
	__( 'on the page.', 'evo-support' );
	__( 'Add a condition. A rule without one invites nobody.', 'evo-support' );
	__( 'Add a condition', 'evo-support' );
	__( 'Say', 'evo-support' );
	__( 'A team member who is online', 'evo-support' );
	__( 'With their photo and name. While nobody is online, the rule waits', 'evo-support' );
	__( 'The assistant of the department the chat would start in', 'evo-support' );
	__( 'At any hour. It hands the chat to the team as in any other', 'evo-support' );
	__( 'A team member, or the assistant while nobody is online', 'evo-support' );
	__( 'So the rule works around the clock', 'evo-support' );
	__( 'The chat starts in', 'evo-support' );
	__( 'Where the website starts', 'evo-support' );
	/* translators: %s: the first name of a team member */
	_x( '%s, or whoever is online', 'An invitation preview: the member', 'evo-support' );
	__( 'The pointer heads out of the page, on computers', 'evo-support' );
	__( 'Germany', 'evo-support' );
	__( 'Turning on…', 'evo-support' );
	__( 'at the bottom left', 'evo-support' );
	__( 'at the bottom right', 'evo-support' );
	__( 'on no day', 'evo-support' );
	__( 'The chat shows on your other websites, and on no page of this site', 'evo-support' );
	__( 'The bubble shows on no page, so visitors cannot write to you', 'evo-support' );
	/* translators: %s: a corner of the page, such as at the bottom right */
	_x( 'The bubble shows %s of every page, to signed-in visitors', 'Get started: where on the page', 'evo-support' );
	/* translators: %s: a corner of the page, such as at the bottom right */
	_x( 'The bubble shows %s of every page but the ones you left out', 'Get started: where on the page', 'evo-support' );
	/* translators: %s: a corner of the page, such as at the bottom right */
	_x( 'The bubble shows %s of every page, to every visitor', 'Get started: where on the page', 'evo-support' );
	__( 'Add the people who answer chats with you', 'evo-support' );
	/* translators: 1: names of team members, 2: how many more */
	_x( '%1$s and %2$d more answer chats', 'Get started: names, how many more', 'evo-support' );
	/* translators: %s: the names of team members */
	_x( '%s answer chats', 'Get started: the names of the team', 'evo-support' );
	__( 'The chat on your site', 'evo-support' );
	__( 'Visitors write from the bubble without an account, and their chats arrive in the inbox. It is the one card that cannot be dismissed, as visitors reach you only where the chat shows', 'evo-support' );
	__( 'See it on your site', 'evo-support' );
	__( 'Change where it shows', 'evo-support' );
	__( 'Open the inbox', 'evo-support' );
	__( 'Every page of the site is left out under Shows on, and no other website shows the chat. Visitors cannot start a chat until it shows somewhere', 'evo-support' );
	__( 'The bubble shows on every page now.', 'evo-support' );
	__( 'Show it on every page', 'evo-support' );
	__( 'Choose where it shows', 'evo-support' );
	__( 'Your team', 'evo-support' );
	__( 'In wp-admin the Support agent role shows them the inbox and the articles, the media library and their own profile. Administrators are on the team already', 'evo-support' );
	__( 'Open Team', 'evo-support' );
	__( 'Add your team', 'evo-support' );
	/* translators: %s: the office hours, such as Monday to Friday 9:00 to 17:00 */
	_x( 'Open %s. Outside these hours the chat says when the team is back', 'Get started: the office hours in words', 'evo-support' );
	__( 'Say when the team answers, so visitors know when to expect a reply', 'evo-support' );
	__( 'Change the hours', 'evo-support' );
	/* translators: %s: the office hours, such as Monday to Friday 9:00 to 17:00 */
	_x( 'Without office hours, the team is away only while nobody is online. With them, the chat says when the team is back. They start as %s, and you can change them any time', 'Get started: the office hours in words', 'evo-support' );
	__( 'Office hours are on.', 'evo-support' );
	__( 'Turn on office hours', 'evo-support' );
	__( 'Set the hours', 'evo-support' );
	__( 'The support address', 'evo-support' );
	/* translators: %s: the support address */
	_x( 'Visitors who left get your answers from %s, and their replies come back to the inbox', 'Get started: the support address', 'evo-support' );
	__( 'The address visitors who left get your answers from, and write back to', 'evo-support' );
	__( 'Set it in Email, where you also choose how replies reach the chat and whether new emails to it become tickets', 'evo-support' );
	__( 'Open Email', 'evo-support' );
	__( 'Set the address', 'evo-support' );
	__( 'The look of the bubble', 'evo-support' );
	__( 'Your colour and welcome line are set', 'evo-support' );
	__( 'Your colour, corner and welcome line, so the chat looks like your site', 'evo-support' );
	__( 'Change the look', 'evo-support' );
	__( 'Your assistant', 'evo-support' );
	/* translators: %s: the name of the assistant */
	_x( '%s answers first, and hands a chat to the team when asked', 'Get started: the assistant', 'evo-support' );
	/* translators: %s: the name of the assistant */
	_x( '%s answers first in every chat, on your own OpenAI, Anthropic or Gemini key. It waits for its key', 'Get started: the assistant', 'evo-support' );
	/* translators: %s: the name of the assistant */
	_x( 'Give %s a name and photo in AI assistants. It answers from your knowledge base, where your pages, products and help articles are', 'Get started: the assistant', 'evo-support' );
	__( 'It answers from your knowledge base, where your pages, products and help articles are, and the key stays on this site', 'evo-support' );
	__( 'Give it a key', 'evo-support' );
	/* translators: %s: the name of the assistant */
	_x( 'Open %s', 'Get started: the assistant', 'evo-support' );
	__( 'Open the knowledge base', 'evo-support' );
	__( 'The knowledge base', 'evo-support' );
	__( 'Make a knowledge base. The assistants answer from it, and a public one is a help center for visitors too', 'evo-support' );
	__( 'Make a knowledge base', 'evo-support' );
	/* translators: %d: how many knowledge bases */
	_n( '%d knowledge base, and no help center, as it uses no articles', '%d knowledge bases, and no help center, as none uses articles', 1, 'evo-support' );
	__( 'The help center', 'evo-support' );
	/* translators: 1: how many articles, 2: the address of the help center */
	_n( '%1$d article is public at %2$s', '%1$d articles are public at %2$s', 1, 'evo-support' );
	/* translators: %s: the address of the help center */
	_x( 'Write your first article. The help center opens at %s once one is public, and the assistant reads it too', 'Get started: the help center address', 'evo-support' );
	__( 'The chat asks for a name and email before it starts, and your forms are set', 'evo-support' );
	__( 'Your forms are set, and the chat starts at once', 'evo-support' );
	__( 'Ask for a name and email before a chat, and make forms for what visitors send you', 'evo-support' );
	__( 'Open Forms', 'evo-support' );
	__( 'Connect an AI agent', 'evo-support' );
	/* translators: %s: the names of AI agents */
	_n( '%s is connected and works as you allowed it', '%s are connected and work as you allowed them', 1, 'evo-support' );
	__( 'Claude, ChatGPT or another agent answers and sorts chats, sets up the plugin and writes the knowledge base, as you allow it', 'evo-support' );
	__( 'AI agents need WordPress 6.9 or later. Update WordPress to connect one', 'evo-support' );
	__( 'Open AI agents', 'evo-support' );
	__( 'Connect an agent', 'evo-support' );
	__( 'Plugins on this site', 'evo-support' );
	__( 'Evo Support works with these plugins, beside each chat and in what the assistant may look up', 'evo-support' );
	__( 'Works already', 'evo-support' );
	__( 'Partly off', 'evo-support' );
	__( 'Your other websites', 'evo-support' );
	/* translators: %d: how many websites */
	_n( 'The chat shows on %d other website, answered from this inbox', 'The chat shows on %d other websites, answered from this inbox', 1, 'evo-support' );
	__( 'Show the same chat on your other websites, answered from this inbox', 'evo-support' );
	__( 'Open Websites', 'evo-support' );
	__( 'Add a website', 'evo-support' );
	__( 'Sound, browser notifications and emails, so no chat waits unseen', 'evo-support' );
	__( 'Each member starts with what Notifications sets, and changes it for themselves in Your profile', 'evo-support' );
	__( 'Open Notifications', 'evo-support' );
	__( 'WordPlus Cloud', 'evo-support' );
	__( 'Messages arrive at once. Calls and push are on', 'evo-support' );
	__( 'Messages arrive every few seconds without it. With WordPlus Cloud they arrive at once, and calls with visitors and push to your phone come with it', 'evo-support' );
	__( 'Optional. Everything in Evo Support works without it, through your own site', 'evo-support' );
	__( 'Get started with Evo Support', 'evo-support' );
	__( 'Chats work already. Set up what this site needs and dismiss the rest. Only the first card is required, and everything can change later in Settings', 'evo-support' );
	__( 'Start here', 'evo-support' );
	__( 'Make it yours', 'evo-support' );
	__( 'Try it and finish', 'evo-support' );
	__( 'Write to the bubble on your site as a visitor, then answer from the inbox. After Finish, Settings open on Websites', 'evo-support' );
	__( 'Write to the bubble on your site as a visitor, then answer from the inbox', 'evo-support' );
	__( 'Every chat starts in General, with the whole team. When chats need a team, hours or an assistant of their own, add a department', 'evo-support' );
	/* translators: %s: the name of the assistant */
	_x( 'Saved and working. %s answers first now.', 'Get started: the assistant', 'evo-support' );
	__( 'A key for your assistant', 'evo-support' );
	__( 'Save the key', 'evo-support' );
	/* translators: 1: the name of the assistant, 2: its cost of one chat */
	_x( 'Kept on this site, and checked with the provider now. %1$s then answers first in General, with the fast model of your account, for about %2$s a chat. Its name, photo, instructions and model are in AI assistants.', 'Get started: the assistant, its cost a chat', 'evo-support' );
	/* translators: %s: the name of the assistant */
	_x( 'Kept on this site, and checked with the provider now. %s then answers first in General, with the fast model of your account. Its name, photo, instructions and model are in AI assistants.', 'Get started: the assistant', 'evo-support' );
	/* translators: 1: a day, 2: a time, 3: a time */
	_x( '%1$s %2$s to %3$s', 'Office hours: a day, two times', 'evo-support' );
	/* translators: 1: a day, 2: a day, 3: a time, 4: a time */
	_x( '%1$s to %2$s %3$s to %4$s', 'Office hours: two days, two times', 'evo-support' );
	__( 'What becomes a ticket', 'evo-support' );
	__( 'A ticket is a conversation with a number, a priority and a time to answer by. It stays one thread with everything said before it.', 'evo-support' );
	/* translators: %s: the support address */
	_x( 'Every new email to %s.', 'The support address', 'evo-support' );
	__( 'New emails stay in your mailbox.', 'evo-support' );
	/* translators: %s: the names of forms */
	_x( '%s. Before a chat opens a chat.', 'The names of the forms', 'evo-support' );
	__( 'No form opens tickets yet.', 'evo-support' );
	__( 'Chats left for the team', 'evo-support' );
	__( 'A chat still waiting on the team when the visitor leaves the site, if they gave their email. Their chat says it became a request.', 'evo-support' );
	__( 'Any chat, by the team', 'evo-support' );
	__( 'Make it a ticket, in the head of the chat. Always there.', 'evo-support' );
	__( 'Numbers', 'evo-support' );
	__( 'Next number', 'evo-support' );
	__( 'Only ever goes up. Start from the numbers of a help desk you used before.', 'evo-support' );
	/* translators: 1: the next number, 2: the same number */
	_x( 'Visitors read Request %1$d, the team Ticket %2$d.', 'The next number, twice', 'evo-support' );
	__( 'Replies', 'evo-support' );
	__( 'Undo a reply', 'evo-support' );
	__( 'A reply to a ticket on a computer waits this long before it goes, with Undo on it in the ticket. A reply with files, or to a visitor on the site now, goes at once.', 'evo-support' );
	__( 'For 10 seconds', 'evo-support' );
	__( 'For 30 seconds', 'evo-support' );
	__( 'For 1 minute', 'evo-support' );
	__( 'For 2 minutes', 'evo-support' );
	__( 'Off, it goes at once', 'evo-support' );
	__( 'The default of every department. A ticket is due within these, counted from when it began to wait on the team.', 'evo-support' );
	__( 'When the next answer of the team is due, shown on each ticket and used to sort them.', 'evo-support' );
	__( 'Answer within', 'evo-support' );
	__( 'From the moment a ticket waits on the team.', 'evo-support' );
	__( '2 working days', 'evo-support' );
	__( '8 hours', 'evo-support' );
	__( '4 hours', 'evo-support' );
	__( '2 hours', 'evo-support' );
	__( 'Only in office hours', 'evo-support' );
	__( 'Of the department of the ticket. A ticket on Friday at 16:00 is due on the next day its department is open.', 'evo-support' );
	/* translators: %s: office hours, such as Monday to Friday 9:00 to 17:00 */
	_x( '%s, from Team.', 'Office hours in words', 'evo-support' );
	__( 'Office hours are off in Team, so the times run day and night.', 'evo-support' );
	__( 'Set their own', 'evo-support' );
	__( 'Email when overdue', 'evo-support' );
	__( 'Once, to whoever has the ticket, or to the team when nobody has it.', 'evo-support' );
	__( 'Waiting on the visitor', 'evo-support' );
	__( 'After the team answered with Wait for their answer.', 'evo-support' );
	__( 'Remind them by email after', 'evo-support' );
	__( 'One email, with the question of the team quoted.', 'evo-support' );
	__( 'Off while To visitors who left is off, in', 'evo-support' );
	__( '2 days', 'evo-support' );
	__( '3 days', 'evo-support' );
	__( '5 days', 'evo-support' );
	__( 'Solve it after', 'evo-support' );
	__( 'With the last email, which asks how the help was.', 'evo-support' );
	__( 'With no email to the visitor. The last email is off in', 'evo-support' );
	__( '14 days', 'evo-support' );
	__( 'When they write again', 'evo-support' );
	__( 'As a closed chat does: it starts a new one.', 'evo-support' );
	__( 'As a closed chat does: it opens the same conversation again.', 'evo-support' );
	/* translators: %s: how many days */
	_x( 'As a closed chat does: it opens the same conversation again for %s days, then starts a new one.', 'A number of days', 'evo-support' );
	__( 'When a chat closes, on this site in Websites', 'evo-support' );
	__( 'Visitors see their requests', 'evo-support' );
	__( 'Always in the chat, under Your chats, and in every email.', 'evo-support' );
	__( 'On a page of the site', 'evo-support' );
	/* translators: %s: the address of the page */
	_x( '%s under the help center, and the block Your requests for any page. Guests get a link by email, for one hour.', 'The address of the page', 'evo-support' );
	__( 'In My account', 'evo-support' );
	__( 'Needs WooCommerce.', 'evo-support' );
	__( 'Support requests beside Orders, for customers who are signed in. From WooCommerce.', 'evo-support' );
	/* translators: %s: a domain, such as example.com */
	_x( 'every subdomain of %s', 'An address of a website', 'evo-support' );
	/* translators: %s: a domain, such as example.com */
	_x( '%s and every subdomain of it', 'An address of a website', 'evo-support' );
	__( 'no chats yet', 'evo-support' );
	__( 'For signed-in visitors', 'evo-support' );
	__( 'On every page but some', 'evo-support' );
	__( 'On every page', 'evo-support' );
	/* translators: %s: how long ago, such as 5 minutes ago */
	_x( 'Seen %s', 'A website: when a browser there last reported in', 'evo-support' );
	__( 'Waiting for its first visitor', 'evo-support' );
	__( 'That website is gone', 'evo-support' );
	__( 'It was removed. Its chats stay in the inbox, in their departments.', 'evo-support' );
	__( 'Where the chat shows', 'evo-support' );
	__( 'Every website answers into this inbox, with the same team. Each has its own look, and offers the departments you pick for it.', 'evo-support' );
	_x( 'AJAX mode', 'A website whose chat asks the site for news, not over WebSocket', 'evo-support' );
	__( 'Get the code', 'evo-support' );
	__( 'Offers', 'evo-support' );
	__( 'Its look is the site default', 'evo-support' );
	/* translators: 1: an address, 2: the name of a website */
	_x( '%1$s added to %2$s', 'An address added to a website', 'evo-support' );
	/* translators: 1: an address, 2: how many times */
	_n( '%1$s tried to show it %2$d time this week.', '%1$s tried to show it %2$d times this week.', 1, 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'The chat of %s was refused on another address', 'A website', 'evo-support' );
	__( 'The chat was refused on another address', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'Add the address to %s', 'A website', 'evo-support' );
	__( 'Add as a website of its own', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'It is not an address of %s, so the chat never started there and nothing was answered.', 'A website', 'evo-support' );
	__( 'It is not an address of any of your websites, so the chat never started there and nothing was answered.', 'evo-support' );
	__( 'Shared by every website', 'evo-support' );
	__( 'Set once, for all of them. The page of each website holds the rest.', 'evo-support' );
	/* translators: %s: the address of this site */
	_x( 'The site default is on %s. Each website may set its own colour, button icon, corner, welcome line, colour scheme and font.', 'This site', 'evo-support' );
	__( 'Of each department, not of a website.', 'evo-support' );
	/* translators: %s: the names of the team */
	_x( '%s. Each department names who of them answer there.', 'The team, on Settings, Websites', 'evo-support' );
	/* translators: %s: the names of the assistants */
	_x( '%s. Their answers on every website are counted together.', 'The assistants, on Settings, Websites', 'evo-support' );
	__( 'None yet.', 'evo-support' );
	__( 'Files and calls', 'evo-support' );
	__( 'Kinds, sizes, the storage, video and screen sharing. A website turns them off.', 'evo-support' );
	_x( 'Email', 'Shared by every website: the main support address', 'evo-support' );
	__( 'The same sound, push and emails, each naming the website.', 'evo-support' );
	__( 'Without WordPlus Cloud, the chat on each website asks this site for news every few seconds while it is open. Calls and guiding need the cloud.', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( '%s added. Put its code on its pages.', 'A website', 'evo-support' );
	__( 'Add the website', 'evo-support' );
	/* translators: 1: the first name of a team member, 2: the name of a website */
	_x( 'Over the chat, and in the emails to its visitors: “%1$s at %2$s”.', 'Add a website: a team member, the name', 'evo-support' );
	__( 'Over the chat, and in the emails to its visitors.', 'evo-support' );
	/* translators: %1$s: a domain, such as example.com */
	_x( 'The chat starts only on this address, over HTTPS. The website keeps %1$s: add its subdomains on its page, or *.%1$s for every one of them. Another domain is a website of its own.', 'Add a website: the domain of the address typed', 'evo-support' );
	__( 'The chat starts only on this address, over HTTPS. A website keeps the addresses of one domain: add its subdomains on its page, or *.example.com for every one of them.', 'evo-support' );
	__( 'The departments it offers', 'evo-support' );
	/* translators: %s: the address of this site */
	_x( 'It starts with the look of %s. Change it on its page after.', 'Add a website: this site', 'evo-support' );
	__( 'everyone on the team', 'evo-support' );
	__( 'its own hours', 'evo-support' );
	__( 'the hours of the site', 'evo-support' );
	/* translators: 1: who answers, 2: their hours */
	_x( '%1$s, %2$s', 'A department: who answers, their hours', 'evo-support' );
	__( 'The team replies by email', 'evo-support' );
	/* translators: 1: the name of an assistant, 2: the names of team members */
	_n( '%1$s answers now, %2$s is online', '%1$s answers now, %2$s are online', 1, 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s answers now', 'An assistant, in the preview of the choice', 'evo-support' );
	/* translators: 1: how long ago, such as 5 minutes ago, 2: the address of a page */
	_x( 'Seen %1$s on %2$s', 'A website: when, then the page', 'evo-support' );
	__( 'WebSocket', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( '%s saved', 'A website', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'Open %s', 'A website', 'evo-support' );
	__( 'Over its chat, and in the emails to its visitors.', 'evo-support' );
	/* translators: 1: the first name of a team member, 2: the name of a website */
	_x( 'Emails come from “%1$s at %2$s”.', 'A website: a team member, its name', 'evo-support' );
	__( 'Addresses', 'evo-support' );
	/* translators: %1$s: a domain, such as example.com */
	_x( 'The chat starts only on these, over HTTPS. All are on %1$s: its subdomains, *.%1$s for every one of them, and where you develop it, such as localhost or a .test name. Another domain is a website of its own.', 'A website: its domain', 'evo-support' );
	__( 'The chat starts only on these, over HTTPS. A website keeps the addresses of one domain, with its subdomains and where you develop it. Another domain is a website of its own.', 'evo-support' );
	_x( 'Development', 'An address a website is developed on', 'evo-support' );
	/* translators: %s: an address of a website */
	_x( 'Remove %s', 'An address of a website', 'evo-support' );
	__( 'Another address', 'evo-support' );
	/* translators: %1$s: a domain, such as example.com */
	_x( 'shop.%1$s or *.%1$s', 'Another address of a website', 'evo-support' );
	/* translators: %s: a domain, such as example.com */
	_x( '%s is another domain', 'An address typed on another domain than the website', 'evo-support' );
	/* translators: 1: the name of a website, 2: its domain, such as example.com */
	_x( '%1$s keeps the addresses of %2$s. Each domain is a website of its own, with its own code and look.', 'A website: its name, its domain', 'evo-support' );
	__( 'Add it as a website', 'evo-support' );
	__( 'Help', 'evo-support' );
	/* translators: %s: the names of knowledge bases */
	_x( 'The public articles of the knowledge bases of its departments: %s.', 'A website: its knowledge bases', 'evo-support' );
	__( 'The public articles of the knowledge bases of its departments.', 'evo-support' );
	__( 'Help in the chat', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'A Help tab in the chat on %s, where visitors read articles without leaving the page. In a chat it shows the articles of its department first.', 'A website: its address', 'evo-support' );
	__( 'Link to the help center', 'evo-support' );
	/* translators: %s: the address of the help center */
	_x( 'Opens all articles on %s in a new tab. When off, visitors read them only in the chat.', 'A website: the address of the help center', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'In the chat on %s', 'A website', 'evo-support' );
	/* translators: %s: the address of this site */
	_x( 'Each starts as it is on %s. How they work is set in their own tabs, for every website, and whether an assistant answers is set on each department.', 'This site', 'evo-support' );
	__( 'Files and pictures', 'evo-support' );
	/* translators: %s: the address of this site */
	_x( 'Both ways, kept on %s or in its storage, as the Files tab says.', 'This site', 'evo-support' );
	/* translators: %s: the address of this site */
	_x( 'The rules of the Invitations tab, by their address, time and scroll. Store conditions such as the cart work on %s alone.', 'This site', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'Each page view on %s comes to this site and its inbox, never to WordPlus Cloud.', 'A website', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'A button in the chat header makes the chat fill the browser window on %s, on computers.', 'A website', 'evo-support' );
	__( 'Before following a visitor', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( '%s has no WordPress, so the chat cannot read its cookie banner by itself.', 'A website', 'evo-support' );
	__( 'Wait until the page says the visitor agreed', 'evo-support' );
	__( 'Nothing is followed before it. The chat itself works anyway.', 'evo-support' );
	__( 'Follow every visitor', 'evo-support' );
	__( 'Call it from the banner when the visitor agrees, and with false when they take it back.', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'Pause the chat on %s', 'A website', 'evo-support' );
	__( 'Its code stays on the pages and shows nothing until you turn this off. Chats under way stay in the inbox, and their visitors get your replies by email.', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'Remove %s', 'A website', 'evo-support' );
	__( 'Its chats stay in the inbox, in their departments. Its code stops working, so take it off its pages too.', 'evo-support' );
	__( 'Remove the website', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( '%s removed', 'A website', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'The icon of %s fetched', 'A website: its address', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'Your image, in the inbox and Settings. Remove it for the icon of %s.', 'A website: its address', 'evo-support' );
	__( 'The Site Icon of this site, from Settings, General. Choose an image to show another.', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'The icon of %s, kept on this site. Choose an image to show another.', 'A website: its address', 'evo-support' );
	/* translators: %s: why no icon was found */
	_x( '%s Its initials show meanwhile.', 'A website: why no icon was found', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'Read from %s in a moment. Its initials show meanwhile.', 'A website: its address', 'evo-support' );
	__( 'Icon in the admin', 'evo-support' );
	__( 'An icon for the website', 'evo-support' );
	__( 'Fetch again', 'evo-support' );
	__( 'Colour of its square', 'evo-support' );
	__( 'Behind its two letters while it has no icon. Empty, it takes the colour of its chat', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'Remove %s?', 'A website', 'evo-support' );
	__( 'Uses the site default until you set its own', 'evo-support' );
	__( 'The button, the chat header and the messages of the visitor', 'evo-support' );
	__( 'On the button that opens the chat', 'evo-support' );
	__( 'Button icon of the website', 'evo-support' );
	__( 'Beside the button, and first in the chat where its department has none', 'evo-support' );
	__( 'The welcome line with the faces of the team, until the visitor opens the chat or closes the card', 'evo-support' );
	__( 'Of the chat and the card beside the button', 'evo-support' );
	__( 'Of the chat, the card beside the button and invitations', 'evo-support' );
	__( 'the font of the page', 'evo-support' );
	__( 'Help tab', 'evo-support' );
	__( 'In the colour above', 'evo-support' );
	__( 'The lead line and search hint of the help center', 'evo-support' );
	__( 'Words of its own after 1.0', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'On %s', 'The preview of a website: its address', 'evo-support' );
	__( 'Not set here', 'evo-support' );
	/* translators: %s: the address of this site */
	_x( 'The chat takes this from %s', 'This site', 'evo-support' );
	__( 'The language of this site. Per website after 1.0', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'Who answers on %s, with their hours, assistant and knowledge bases, is set on each department.', 'A website', 'evo-support' );
	__( 'Offered here', 'evo-support' );
	__( 'Visitors choose', 'evo-support' );
	__( 'The chat first asks visitors to pick one of the departments offered here. When off, chats start in the department below, and its assistant moves them by topic.', 'evo-support' );
	__( 'The question', 'evo-support' );
	__( 'Shown above the choice, in the language of the site.', 'evo-support' );
	__( 'Offer Something else', 'evo-support' );
	__( 'It starts in the department below, whose assistant moves it by topic.', 'evo-support' );
	__( 'With the pre-chat form on, the choice is its first field.', 'evo-support' );
	__( 'Preview of the choice', 'evo-support' );
	__( 'Something else', 'evo-support' );
	__( 'We find the right person', 'evo-support' );
	__( 'Chats start in', 'evo-support' );
	__( 'When a visitor picks Something else, or a chat starts from an email or an invitation. A page rule comes first.', 'evo-support' );
	/* translators: 1: the address of a website, 2: the names of its other departments */
	_x( 'Every chat on %1$s starts here, unless a page rule names another. Its assistant moves a chat that belongs to %2$s.', 'A website, its other departments', 'evo-support' );
	__( 'Its chats', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'All go to %s', 'A department', 'evo-support' );
	__( 'There is one department, so visitors are never asked to pick one.', 'evo-support' );
	/* translators: %s: the title of the WordPress site */
	_x( 'Empty for the title of the site, %s.', 'This site: its name', 'evo-support' );
	__( 'A new key. The old one no longer signs anyone in.', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'Put the chat on %s', 'A website', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'Add this to every page of %s, before </body>', 'A website', 'evo-support' );
	_x( 'Copied', 'A button, after copying', 'evo-support' );
	__( 'Copy the code', 'evo-support' );
	__( 'With a tag manager, Webflow, Shopify, Squarespace or Wix, paste it where the site takes code for the end of every page.', 'evo-support' );
	__( 'Its chats start in', 'evo-support' );
	__( 'For pages about one department, as page rules do on this site. Put this code on those pages, and the one above everywhere else.', 'evo-support' );
	__( 'Where the website says', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'Load it from %s itself', 'A website', 'evo-support' );
	/* translators: 1: the address of a website, 2: the address of the file there */
	_x( 'Save this file in the root folder of %1$s, so it opens at %2$s. It loads the chat from this site and never needs to change. Then put this on every page in place of the code above.', 'A website: its address, the address of the file there', 'evo-support' );
	/* translators: %s: the name of a file */
	_x( 'Download %s', 'A file name', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'If %s sets a Content Security Policy', 'A website', 'evo-support' );
	__( 'Add these addresses to its policy, or the browser stops the chat there without a word.', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'Visitors who are signed in on %s', 'A website', 'evo-support' );
	/* translators: 1: the address of a website, 2: the name of a website */
	_x( 'The page may tell the chat their name and email, before the code above or later. Signed by the server of %1$s with this key, the team sees them by name in Visitors as they browse, as Signed in on %2$s. Without the signature they show only once they open the chat, as given by the visitor. Once they sign out, tell it too, so the next person on the same browser starts as a guest.', 'A website: its address, its name', 'evo-support' );
	_x( 'Hide', 'A key', 'evo-support' );
	_x( 'Show', 'A key', 'evo-support' );
	__( 'Make a new key', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'Keep the key on the server of %s. It never goes into a page.', 'A website', 'evo-support' );
	__( 'Check that it works', 'evo-support' );
	__( 'Checking', 'evo-support' );
	__( 'Works', 'evo-support' );
	__( 'Needs a fix', 'evo-support' );
	__( 'Not checked yet.', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'The code is on %s', 'A website', 'evo-support' );
	__( 'The chat started there', 'evo-support' );
	__( 'A message reaches this inbox', 'evo-support' );
	__( 'Every few seconds', 'evo-support' );
	__( 'Found on its home page. Pages that add it with a tag manager show in the next step.', 'evo-support' );
	__( 'Not on its home page yet. Add it before </body> of every page, then check again. Pages that add it with a tag manager show in the next step.', 'evo-support' );
	/* translators: %d: an HTTP status code, such as 404 */
	_x( 'Its home page answered %d. Pages that add the code with a tag manager show in the next step.', 'An HTTP status', 'evo-support' );
	__( 'Its home page did not answer this site. Pages that add the code with a tag manager show in the next step.', 'evo-support' );
	__( 'It has no address of its own to look at, only its subdomains. The next step shows where the chat started.', 'evo-support' );
	/* translators: 1: how many times, 2: an address, 3: the name of a website */
	_n( 'Refused %1$d time on %2$s, which is not an address of %3$s. Is it one of its own?', 'Refused %1$d times on %2$s, which is not an address of %3$s. Is it one of its own?', 1, 'evo-support' );
	/* translators: %s: an address */
	_x( 'Add %s', 'An address', 'evo-support' );
	/* translators: 1: the address of a page, 2: how long ago, such as 5 minutes ago */
	_x( 'The browser of a visitor reported in from %1$s, %2$s.', 'A page, how long ago', 'evo-support' );
	/* translators: %s: how long ago, such as 5 minutes ago */
	_x( 'The browser of a visitor reported in %s.', 'How long ago', 'evo-support' );
	__( 'No browser has reported in from it yet. Open a page with the code.', 'evo-support' );
	/* translators: %s: how long ago, such as 5 minutes ago */
	_x( 'A test message reached the inbox %s, marked Test.', 'How long ago', 'evo-support' );
	__( 'The test opens the chat there with a check, and your message lands in the inbox marked Test.', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'Open %s with a test chat', 'A website', 'evo-support' );
	/* translators: %s: the address of this site */
	_x( 'Without WordPlus Cloud the chat asks %s for news every few seconds while it is open. Calls and guiding need the cloud.', 'This site', 'evo-support' );
	__( 'Hours here', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'Set on each department. The chat on %s says the team is in while one of them is open.', 'A website', 'evo-support' );
	/* translators: %s: the address of a website */
	_x( 'The hours of the departments offered on %s', 'A website', 'evo-support' );
	__( 'No office hours, it answers whenever one of its members is online', 'evo-support' );
	/* translators: %s: the hours of a department */
	_x( '%s, its own.', 'Hours of a department', 'evo-support' );
	/* translators: %s: the hours of a department */
	_x( '%s, the site default.', 'Hours of a department', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'Change on %s', 'A department', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s answers here now', 'An assistant', 'evo-support' );
	__( 'Chats here go straight to the team now', 'evo-support' );
	__( 'Who answers here', 'evo-support' );
	__( 'Set on each department, for every website that offers it.', 'evo-support' );
	__( 'No assistant, straight to the team', 'evo-support' );
	/* translators: 1: the name of a department, 2: the name of a website */
	_x( 'Saved on %1$s, the only department of %2$s.', 'A department, a website', 'evo-support' );
	/* translators: %s: the names of knowledge bases */
	_x( 'From %s', 'A department: its knowledge bases', 'evo-support' );
	/* translators: %s: the names of team members */
	_x( 'Then %s', 'A department: the team after its assistant', 'evo-support' );
	/* translators: %s: the names of team members */
	_x( 'Answered by %s', 'A department: its team', 'evo-support' );
	/* translators: 1: the items before the last, 2: the last item */
	_x( '%1$s and %2$s', 'A list in a sentence: the items before the last, then the last', 'evo-support' );
	__( 'The page is', 'evo-support' );
	__( 'The address contains', 'evo-support' );
	__( 'Time on the page, at least', 'evo-support' );
	__( 'Pages seen this visit, at least', 'evo-support' );
	__( 'Time on the site, at least', 'evo-support' );
	__( 'They came from', 'evo-support' );
	__( 'It is their', 'evo-support' );
	__( 'Their country is', 'evo-support' );
	__( 'They use', 'evo-support' );
	__( 'They scrolled at least', 'evo-support' );
	__( 'They are about to leave', 'evo-support' );
	__( 'Your site sends the event', 'evo-support' );
	_x( 'a help article', 'An invitation rule: the page is', 'evo-support' );
	_x( 'the home page', 'An invitation rule: the page is', 'evo-support' );
	_x( 'a search engine', 'An invitation rule: they came from', 'evo-support' );
	_x( 'social media', 'An invitation rule: they came from', 'evo-support' );
	_x( 'an email', 'An invitation rule: they came from', 'evo-support' );
	_x( 'a campaign link', 'An invitation rule: they came from', 'evo-support' );
	_x( 'nowhere, typed in', 'An invitation rule: they came from', 'evo-support' );
	_x( 'first visit', 'An invitation rule: it is their', 'evo-support' );
	_x( 'return visit', 'An invitation rule: it is their', 'evo-support' );
	_x( 'a phone', 'An invitation rule: they use', 'evo-support' );
	_x( 'a computer', 'An invitation rule: they use', 'evo-support' );
	_x( 'seconds', 'An invitation rule: time on the page, the unit', 'evo-support' );
	_x( 'pages', 'An invitation rule: pages seen, the unit', 'evo-support' );
	_x( 'minutes', 'An invitation rule: time on the site, the unit', 'evo-support' );
	_x( '% of the page', 'An invitation rule: scrolled, the unit', 'evo-support' );
	__( 'Visit', 'evo-support' );
	__( 'Part of the address', 'evo-support' );
	__( 'Country', 'evo-support' );
	__( 'Event name', 'evo-support' );
	/* translators: %s: a page, such as the checkout */
	_x( 'on %s', 'An invitation rule in words: the page, as on the checkout', 'evo-support' );
	/* translators: %s: the words the address contains */
	_x( 'the address contains “%s”', 'An invitation rule in words', 'evo-support' );
	/* translators: %s: how many seconds */
	_n( '%s second on the page', '%s seconds on the page', 1, 'evo-support' );
	/* translators: %s: how many pages */
	_n( '%s page seen', '%s pages seen', 1, 'evo-support' );
	/* translators: %s: how many minutes */
	_n( '%s minute on the site', '%s minutes on the site', 1, 'evo-support' );
	/* translators: %s: where the visitor came from, such as a search engine */
	_x( 'coming from %s', 'An invitation rule in words: as coming from a search engine', 'evo-support' );
	/* translators: %s: which visit, such as first visit */
	_x( 'on their %s', 'An invitation rule in words: as on their first visit', 'evo-support' );
	/* translators: %s: a country, such as Germany */
	_x( 'in %s', 'An invitation rule in words: the country, as in Germany', 'evo-support' );
	/* translators: %s: a device, such as a phone */
	_x( 'on %s', 'An invitation rule in words: the device, as on a phone', 'evo-support' );
	/* translators: %s: a number */
	_x( '%s%% scrolled', 'An invitation rule in words: how far down the page', 'evo-support' );
	__( 'about to leave', 'evo-support' );
	/* translators: %s: the name of an event the site sends */
	_x( 'the site sends “%s”', 'An invitation rule in words: the event', 'evo-support' );
	__( 'No conditions yet, so it never invites', 'evo-support' );
	/* translators: %s: the conditions of the rule */
	_x( 'When %s', 'An invitation rule in words: its conditions', 'evo-support' );
	_x( ' and ', 'Between the conditions of an invitation rule in words', 'evo-support' );
	__( 'From the assistant', 'evo-support' );
	__( 'Team, or the assistant', 'evo-support' );
	__( 'From the team', 'evo-support' );
	_x( 'Off', 'An invitation rule turned off', 'evo-support' );
	/* translators: 1: how many times, 2: a number */
	_n( 'Shown %1$s time this month, %2$s%% answered', 'Shown %1$s times this month, %2$s%% answered', 1, 'evo-support' );
	/* translators: %s: how many times */
	_n( 'Shown %s time before it was turned off', 'Shown %s times before it was turned off', 1, 'evo-support' );
	/* translators: %s: how many times */
	_n( 'Not shown this month, %s time before', 'Not shown this month, %s times before', 1, 'evo-support' );
	__( 'New, not shown yet', 'evo-support' );
	_x( 'read chats', 'An AI agent can', 'evo-support' );
	_x( 'write drafts', 'An AI agent can', 'evo-support' );
	_x( 'reply', 'An AI agent can', 'evo-support' );
	_x( 'assign and close', 'An AI agent can', 'evo-support' );
	_x( 'change the knowledge base', 'An AI agent can', 'evo-support' );
	_x( 'Can do nothing yet', 'An AI agent with no ability ticked', 'evo-support' );
	/* translators: %s: what an AI agent is allowed to do, as read chats and reply */
	_x( 'Can %s', 'What an AI agent is allowed to do', 'evo-support' );
	/* translators: %s: a time */
	_x( 'tomorrow at %s', 'When the team is back', 'evo-support' );
	_x( 'The team', 'Who guides on the page, when no name is known', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'You showed %s this page', 'An event in the chat, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Not now. %s helps you here in the chat.', 'An event in the chat, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Not now. %s still sees the page and points the way.', 'An event in the chat, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s can click and type for you', 'An event in the chat, a team member', 'evo-support' );
	_x( 'You took control back', 'An event in the chat', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s gave the control back to you', 'An event in the chat, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s stopped seeing the page', 'An event in the chat, a team member', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'You asked to see the page of %s', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor */
	_x( '%1$s asked to see the page of %2$s', 'An event in the inbox: a team member, the visitor', 'evo-support' );
	_x( 'You took back the request', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s took back the request', 'An event in the inbox, a team member', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s chose not to show the page', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s showed you the page', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: the name of a team member */
	_x( '%1$s showed %2$s the page', 'An event in the inbox: the visitor, a team member', 'evo-support' );
	_x( 'You asked to control the page', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s asked to control the page', 'An event in the inbox, a team member', 'evo-support' );
	_x( 'You took back the request to control', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s took back the request to control', 'An event in the inbox, a team member', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s kept the control of the page', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s let you click and type on the page', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: the name of a team member */
	_x( '%1$s let %2$s click and type on the page', 'An event in the inbox: the visitor, a team member', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s took control back', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'You gave the control back to %s', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor */
	_x( '%1$s gave the control back to %2$s', 'An event in the inbox: a team member, the visitor', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: how many minutes */
	_x( 'You stopped seeing the page of %1$s, after %2$d min', 'An event in the inbox: the visitor, minutes', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor, 3: how many minutes */
	_x( '%1$s stopped seeing the page of %2$s, after %3$d min', 'An event in the inbox: a team member, the visitor, minutes', 'evo-support' );
	/* translators: %d: how many minutes */
	_x( 'The page view ended after %d min', 'An event in the inbox, minutes', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: how many minutes */
	_x( '%1$s stopped showing the page, after %2$d min', 'An event in the inbox: the visitor, minutes', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: how many minutes */
	_x( '%1$s left the site, so the page view ended after %2$d min', 'An event in the inbox: the visitor, minutes', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s left the site', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s was told', 'A visitor, after a request was decided', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of a tool of the assistant */
	_x( '%1$s declined %2$s.', 'An event in the inbox: a team member, a tool', 'evo-support' );
	/* translators: %s: the name of a tool of the assistant */
	_x( 'You declined %s.', 'An event in the inbox: a tool', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of a tool of the assistant */
	_x( '%1$s approved %2$s, and it could not run.', 'An event in the inbox: a team member, a tool', 'evo-support' );
	/* translators: %s: the name of a tool of the assistant */
	_x( 'You approved %s, and it could not run.', 'An event in the inbox: a tool', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of a tool of the assistant */
	_x( '%1$s approved %2$s with values changed.', 'An event in the inbox: a team member, a tool', 'evo-support' );
	/* translators: %s: the name of a tool of the assistant */
	_x( 'You approved %s with values changed.', 'An event in the inbox: a tool', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of a tool of the assistant */
	_x( '%1$s approved %2$s.', 'An event in the inbox: a team member, a tool', 'evo-support' );
	/* translators: %s: the name of a tool of the assistant */
	_x( 'You approved %s.', 'An event in the inbox: a tool', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s joined the chat', 'A team member took the chat', 'evo-support' );
	/* translators: %s: the name of who closed the chat */
	_x( '%s closed the chat', 'An event in the chat', 'evo-support' );
	_x( 'The chat was closed', 'An event in the chat', 'evo-support' );
	/* translators: %s: the name of who opened the chat again */
	_x( '%s opened the chat again', 'An event in the chat', 'evo-support' );
	_x( 'You opened the chat again', 'An event in the chat', 'evo-support' );
	_x( 'The assistant asked the team to reply here', 'An event in the chat', 'evo-support' );
	_x( 'You asked for a person', 'An event in the chat', 'evo-support' );
	_x( 'You marked the answer as helpful', 'An event in the chat', 'evo-support' );
	/* translators: %s: the email address of the visitor */
	_x( 'The team will reply to %s when they are back', 'An event in the chat, the email address', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'The assistant cannot answer right now. %s will reply here.', 'An event in the chat, a team member', 'evo-support' );
	_x( 'The assistant cannot answer right now. The team will reply here.', 'An event in the chat', 'evo-support' );
	/* translators: %s: the time the team is back, such as 9:00 AM */
	_x( 'Nobody is online now. The team is back at %s.', 'An event in the chat, a time', 'evo-support' );
	_x( 'Nobody is online now. The team replies by email.', 'An event in the chat', 'evo-support' );
	_x( 'The team has not replied yet, so the AI assistant answers meanwhile. A person still replies here.', 'An event in the chat', 'evo-support' );
	_x( 'You said the help was not good', 'An event in the chat', 'evo-support' );
	_x( 'You said the help was good', 'An event in the chat', 'evo-support' );
	_x( 'You left your email, and the team answered there', 'An event in the chat', 'evo-support' );
	_x( 'You are back on the site, so answers come here now', 'An event in the chat', 'evo-support' );
	/* translators: 1: the name of who invited the visitor, 2: the address of the page */
	_x( '%1$s invited you on %2$s', 'An event in the chat: who, on which page', 'evo-support' );
	/* translators: %s: the title of an article of the help center */
	_x( 'You opened the chat from “%s”', 'An event in the chat, an article of the help center', 'evo-support' );
	/* translators: %s: the title of an article of the help center */
	_x( 'You asked about “%s”', 'An event in the chat, an article of the help center', 'evo-support' );
	/* translators: %s: what the visitor searched for */
	_x( 'You searched help for “%s”', 'An event in the chat, a search of the help center', 'evo-support' );
	_x( 'You started a chat', 'An event in the chat, from the Help tab', 'evo-support' );
	_x( 'You opened the chat from Help', 'An event in the chat', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'Moved to %s', 'An event in the chat, a department', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s passed your question on', 'Under the line of a move: a team member', 'evo-support' );
	_x( 'assistant', 'Under the line of a move: the last word of the name of an assistant', 'evo-support' );
	/* translators: %s: the name of an assistant without its last word, such as Shop for Shop assistant */
	_x( 'The %s passed your question on', 'Under the line of a move: the name of an assistant, ending in that word', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( 'The assistant %s passed your question on', 'Under the line of a move: the name of an assistant', 'evo-support' );
	/* translators: 1: the name of an MCP server, 2: the name of an assistant */
	_x( 'Only the team sees this: %1$s did not answer, and %2$s answered without it', 'An event in the inbox: an MCP server, an assistant', 'evo-support' );
	/* translators: 1: the name of a department, 2: the name of an assistant, 3: why it moved the chat */
	_x( 'Moved to %1$s by %2$s: %3$s', 'An event in the inbox: a department, an assistant, why', 'evo-support' );
	/* translators: 1: the name of a department, 2: the name of an assistant */
	_x( 'Moved to %1$s by %2$s', 'An event in the inbox: a department, an assistant', 'evo-support' );
	/* translators: 1: the name of a department, 2: the names of its members */
	_x( 'Moved to %1$s by you. %2$s are told', 'An event in the inbox: a department, its members', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'Moved to %s by you', 'An event in the inbox, a department', 'evo-support' );
	/* translators: 1: the name of a website, 2: the name of a department, 3: the address of a page */
	_x( 'Started on %1$s, in %2$s, on the page %3$s', 'An event in the inbox: a website, a department, a page', 'evo-support' );
	/* translators: 1: the name of a website, 2: the name of a department */
	_x( 'Started on %1$s, in %2$s', 'An event in the inbox: a website, a department', 'evo-support' );
	/* translators: 1: the name of a website, 2: the address of a page */
	_x( 'Started on %1$s, on the page %2$s', 'An event in the inbox: a website, a page', 'evo-support' );
	/* translators: %s: the name of a website */
	_x( 'Started on %s', 'An event in the inbox, a website', 'evo-support' );
	/* translators: 1: the name of a department, 2: the address of a page */
	_x( 'Started in %1$s, on the page %2$s', 'An event in the inbox: a department, a page', 'evo-support' );
	/* translators: %s: the name of a department */
	_x( 'Started in %s', 'An event in the inbox, a department', 'evo-support' );
	_x( 'You took over from the assistant', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s took over from the assistant', 'An event in the inbox, a team member', 'evo-support' );
	_x( 'You took the chat', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s took the chat', 'An event in the inbox, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'You assigned the chat to %s', 'An event in the inbox, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s assigned the chat to you', 'An event in the inbox, a team member', 'evo-support' );
	/* translators: 1: the name of the team member who assigned, 2: the name of the team member assigned */
	_x( '%1$s assigned the chat to %2$s', 'An event in the inbox, two team members', 'evo-support' );
	_x( 'You unassigned the chat', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s unassigned the chat', 'An event in the inbox, a team member', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Closed, as %s left with no way to reach them', 'An event in the inbox, the visitor', 'evo-support' );
	_x( 'The chat was closed', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'You closed the chat. %s was asked how the help was', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor */
	_x( '%1$s closed the chat. %2$s was asked how the help was', 'An event in the inbox: a team member, the visitor', 'evo-support' );
	_x( 'You closed the chat', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s closed the chat', 'An event in the inbox, a team member', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s wrote again, so the chat is open again', 'An event in the inbox, the visitor', 'evo-support' );
	_x( 'You reopened the chat', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s reopened the chat', 'An event in the inbox, a team member', 'evo-support' );
	_x( 'You moved it to Deleted', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s moved it to Deleted', 'An event in the inbox, a team member', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s wrote again, so it came back from Deleted', 'An event in the inbox, the visitor', 'evo-support' );
	_x( 'You restored it from Deleted', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s restored it from Deleted', 'An event in the inbox, a team member', 'evo-support' );
	_x( 'Marked as spam', 'An event in the inbox', 'evo-support' );
	_x( 'You marked it as spam', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s marked it as spam', 'An event in the inbox, a team member', 'evo-support' );
	_x( 'Taken out of Spam', 'An event in the inbox', 'evo-support' );
	_x( 'You said it is not spam', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s said it is not spam', 'An event in the inbox, a team member', 'evo-support' );
	/* translators: %d: how many messages */
	_n( '%d message came while it was in Spam', '%d messages came while it was in Spam', 1, 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'The assistant had no answer and handed the chat to %s', 'An event in the inbox, a team member', 'evo-support' );
	_x( 'The assistant had no answer and handed the chat to the team', 'An event in the inbox', 'evo-support' );
	/* translators: 1: how many answers, 2: the name of a team member */
	_n( 'The assistant answered %1$s time and handed the chat to %2$s', 'The assistant answered %1$s times and handed the chat to %2$s', 1, 'evo-support' );
	/* translators: %s: how many answers */
	_n( 'The assistant answered %s time and handed the chat to the team', 'The assistant answered %s times and handed the chat to the team', 1, 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'The assistant answered as often as it may in a day and handed the chat to %s', 'An event in the inbox, a team member', 'evo-support' );
	_x( 'The assistant answered as often as it may in a day and handed the chat to the team', 'An event in the inbox', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: the first name of a team member */
	_x( '%1$s asked for a person. %2$s joined', 'An event in the inbox: the visitor, a team member', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s asked for a person', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s marked the answer as helpful', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: their email address */
	_x( '%1$s left their email, %2$s', 'An event in the inbox: the visitor, the address', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s left the site. Replies go to them by email', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'The team was away. %s left their email and the site, and the team was emailed', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: the time the email was sent, 3: the time it came in */
	_x( '%1$s answered by email at %2$s. It waited in the mailbox and came in at %3$s', 'An event in the inbox: the visitor, two times', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s answered by email', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'You changed the email to %s and sent the reply again', 'An event in the inbox, the address', 'evo-support' );
	/* translators: 1: the name of a team member, 2: an email address */
	_x( '%1$s changed the email to %2$s and sent the reply again', 'An event in the inbox: a team member, the address', 'evo-support' );
	/* translators: %s: an email address */
	_x( 'You gave the email %s to the customer', 'An event in the inbox, the address', 'evo-support' );
	/* translators: 1: the name of a team member, 2: an email address */
	_x( '%1$s gave the email %2$s to the customer', 'An event in the inbox: a team member, the address', 'evo-support' );
	/* translators: 1: the email address before, 2: the email address now */
	_x( 'You changed the email from %1$s to %2$s', 'An event in the inbox: two addresses', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the email address before, 3: the email address now */
	_x( '%1$s changed the email from %2$s to %3$s', 'An event in the inbox: a team member, two addresses', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s came back from the email link. Replies go in the chat now', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: a time, 3: the address of a page */
	_x( '%1$s came back to the site at %2$s, on %3$s', 'An event in the inbox: the visitor, a time, a page', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: a time */
	_x( '%1$s came back to the site at %2$s', 'An event in the inbox: the visitor, a time', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: what they wrote */
	_x( '%1$s said the help was not good: “%2$s”', 'An event in the inbox: the visitor, their words', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: what they wrote */
	_x( '%1$s said the help was good: “%2$s”', 'An event in the inbox: the visitor, their words', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s said the help was not good', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s said the help was good', 'An event in the inbox, the visitor', 'evo-support' );
	_x( 'The assistant could not answer, the API key was refused. Handed to the team.', 'An event in the inbox', 'evo-support' );
	_x( 'The assistant could not answer, the account with the provider has no credit left or reached its limit. Handed to the team.', 'An event in the inbox', 'evo-support' );
	_x( 'The assistant could not answer, the model chosen is not available. Handed to the team.', 'An event in the inbox', 'evo-support' );
	_x( 'The assistant could not answer, the provider did not answer. Handed to the team.', 'An event in the inbox', 'evo-support' );
	_x( 'The assistant could not answer this one. Handed to the team.', 'An event in the inbox', 'evo-support' );
	/* translators: %s: how many minutes */
	_n( 'Nobody of the team replied in %s minute, so the assistant answered. The chat still waits for you', 'Nobody of the team replied in %s minutes, so the assistant answered. The chat still waits for you', 1, 'evo-support' );
	_x( 'Nobody of the team replied in time, so the assistant answered. The chat still waits for you', 'An event in the inbox', 'evo-support' );
	_x( 'Nobody of the team was online, so the visitor was asked for an email', 'An event in the inbox', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor, 3: why they were blocked */
	_x( '%1$s blocked %2$s. Reason: %3$s', 'An event in the inbox: a team member, the visitor, why', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor */
	_x( '%1$s blocked %2$s', 'An event in the inbox: a team member, the visitor', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor */
	_x( '%1$s unblocked %2$s', 'An event in the inbox: a team member, the visitor', 'evo-support' );
	/* translators: 1: the name of an invitation rule, 2: the name of the visitor, 3: the address of a page */
	_x( 'The rule “%1$s” invited %2$s on %3$s', 'An event in the inbox: a rule, the visitor, a page', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: the address of a page */
	_x( 'You invited %1$s on %2$s', 'An event in the inbox: the visitor, a page', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor, 3: the address of a page */
	_x( '%1$s invited %2$s on %3$s', 'An event in the inbox: a team member, the visitor, a page', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s answered the invitation', 'An event in the inbox: the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s left the site', 'An event in the inbox: the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s came back to the site', 'An event in the inbox: the visitor', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: the title of an article of the help center */
	_x( '%1$s opened the chat from “%2$s”', 'An event in the inbox: the visitor, an article of the help center', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: the title of an article of the help center */
	_x( '%1$s asked about “%2$s”', 'An event in the inbox: the visitor, an article of the help center', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: what they searched for */
	_x( '%1$s searched help for “%2$s”', 'An event in the inbox: the visitor, a search', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s started a chat from the Help tab', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s opened the chat from Help', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s sent no fast reply: you had taken it', 'An event in the inbox, an assistant', 'evo-support' );
	/* translators: 1: the name of an assistant, 2: the first name of a team member */
	_x( '%1$s sent no fast reply: %2$s had taken it', 'An event in the inbox: an assistant, a team member', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s sent no fast reply: the team had replied', 'An event in the inbox, an assistant', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s said the reply answered the question', 'An event in the inbox, the visitor, of a fast reply by AI', 'evo-support' );
	/* translators: %s: why the reply was flagged */
	_x( 'You flagged the fast reply: %s', 'An event in the inbox, why', 'evo-support' );
	/* translators: 1: the name of a team member, 2: why the reply was flagged */
	_x( '%1$s flagged the fast reply: %2$s', 'An event in the inbox: a team member, why', 'evo-support' );
	_x( 'You flagged the fast reply', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s flagged the fast reply', 'An event in the inbox, a team member', 'evo-support' );
	_x( 'You approved the fast reply', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s approved the fast reply', 'An event in the inbox, a team member', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s sent no fast reply: the ticket is High or Urgent, so it is the team alone', 'An event in the inbox, an assistant', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s sent no fast reply: the sender has another ticket the team answers', 'An event in the inbox, an assistant', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s sent no fast reply: the email is over 2,000 characters, a long case for the team', 'An event in the inbox, an assistant', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s sent no fast reply: the email has files it does not read', 'An event in the inbox, an assistant', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s sent no fast reply: it answered this sender once today already', 'An event in the inbox, an assistant', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s sent no fast reply: it answers only outside the hours of the department', 'An event in the inbox, an assistant', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s sent no fast reply: its spend of the month is reached', 'An event in the inbox, an assistant', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s sent no fast reply: it is a topic it never answers about', 'An event in the inbox, an assistant', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s sent no fast reply and handed it to the team', 'An event in the inbox, an assistant', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s sent no fast reply: it found nothing in its knowledge to answer from', 'An event in the inbox, an assistant', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s sent no fast reply: its provider did not answer', 'An event in the inbox, an assistant', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s wrote a fast reply, but the email did not go', 'An event in the inbox, an assistant', 'evo-support' );
	/* translators: %s: the name of an assistant */
	_x( '%s sent no fast reply: it cannot answer now, paused or without its key', 'An event in the inbox, an assistant', 'evo-support' );
	_x( 'this tab', 'What the visitor shares', 'evo-support' );
	_x( 'your screen', 'What the visitor shares', 'evo-support' );
	_x( 'Video call started', 'A call in the inbox', 'evo-support' );
	_x( 'Voice call started', 'A call in the inbox', 'evo-support' );
	_x( 'You answered on your phone', 'A call in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s answered on a phone', 'A call in the inbox, a team member', 'evo-support' );
	/* translators: %s: how long the call took, such as 4:05 */
	_x( 'Video call, %s', 'A call in the inbox, its length', 'evo-support' );
	/* translators: %s: how long the call took, such as 4:05 */
	_x( 'Voice call, %s', 'A call in the inbox, its length', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s called off the call', 'A call in the inbox, the visitor', 'evo-support' );
	_x( 'Call not answered', 'A call in the inbox', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s declined the call', 'A call in the inbox, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s did not answer the call', 'A call in the inbox, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Missed video call from %s', 'A call in the inbox, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Missed voice call from %s', 'A call in the inbox, the visitor', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: what they share, such as a tab or a window */
	_x( '%1$s is sharing %2$s with you', 'A call in the inbox: the visitor, what they share', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'You are sharing your screen with %s', 'A call in the inbox, the visitor', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor */
	_x( '%1$s is sharing their screen with %2$s', 'A call in the inbox: a team member, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s stopped sharing', 'A call in the inbox, the visitor', 'evo-support' );
	_x( 'You stopped sharing your screen', 'A call in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s stopped sharing their screen', 'A call in the inbox, a team member', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'You stopped viewing, and the sharing ended for %s', 'A call in the inbox, the visitor', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor */
	_x( '%1$s stopped viewing, and the sharing ended for %2$s', 'A call in the inbox: a team member, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'You asked to see the screen of %s', 'A call in the inbox, the visitor', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor */
	_x( '%1$s asked to see the screen of %2$s', 'A call in the inbox: a team member, the visitor', 'evo-support' );
	_x( 'You took back the request', 'A call in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s took back the request', 'A call in the inbox, a team member', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s chose not to share their screen', 'A call in the inbox, the visitor', 'evo-support' );
	/* translators: %s: how long the call took, such as 4:05 */
	_x( 'Video call, %s', 'A call in the chat, its length', 'evo-support' );
	/* translators: %s: how long the call took, such as 4:05 */
	_x( 'Voice call, %s', 'A call in the chat, its length', 'evo-support' );
	_x( 'Call cancelled', 'A call in the chat', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Missed call from %s', 'A call in the chat, a team member', 'evo-support' );
	_x( 'You declined the call', 'A call in the chat', 'evo-support' );
	_x( 'Nobody could take the call. Write here and the team answers.', 'A call in the chat', 'evo-support' );
	/* translators: 1: what you share, such as this tab or a window, 2: the name of a team member */
	_x( 'You are sharing %1$s with %2$s', 'A call in the chat: what, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s is sharing a screen with you', 'A call in the chat, a team member', 'evo-support' );
	_x( 'You stopped sharing', 'A call in the chat', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s stopped sharing', 'A call in the chat, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s stopped viewing your screen', 'A call in the chat, a team member', 'evo-support' );
	_x( 'You chose not to share your screen', 'A call in the chat', 'evo-support' );
	_x( 'Today', 'A day in the chat', 'evo-support' );
	_x( 'Yesterday', 'A day in the chat', 'evo-support' );
	/* translators: 1: a day, 2: a time */
	_x( '%1$s, %2$s', 'A message: its day, then its time', 'evo-support' );
	/* translators: %d: how many seconds */
	_x( '%d s ago', 'How long ago, in seconds', 'evo-support' );
	/* translators: %d: how many minutes */
	_x( '%d min ago', 'How long ago, in minutes', 'evo-support' );
	/* translators: %d: how many bytes */
	__( '%d B', 'evo-support' );
	/* translators: %d: how many kilobytes */
	__( '%d KB', 'evo-support' );
	/* translators: %s: how many megabytes */
	__( '%s MB', 'evo-support' );
	_x( 'Thumbs up', 'A reaction', 'evo-support' );
	_x( 'Heart', 'A reaction', 'evo-support' );
	_x( 'Laughing', 'A reaction', 'evo-support' );
	_x( 'Thank you', 'A reaction', 'evo-support' );
	__( 'You reacted with thumbs up', 'evo-support' );
	/* translators: %s: the name of who reacted */
	_x( '%s reacted with a thumbs up', 'A reaction, who', 'evo-support' );
	__( 'You reacted with heart', 'evo-support' );
	/* translators: %s: the name of who reacted */
	_x( '%s reacted with a heart', 'A reaction, who', 'evo-support' );
	__( 'You reacted with laughing', 'evo-support' );
	/* translators: %s: the name of who reacted */
	_x( '%s reacted with laughing', 'A reaction, who', 'evo-support' );
	__( 'You reacted with thank you', 'evo-support' );
	/* translators: %s: the name of who reacted */
	_x( '%s reacted with a thank you', 'A reaction, who', 'evo-support' );
	/* translators: %s: an emoji */
	_x( 'You reacted with %s', 'A reaction, its emoji', 'evo-support' );
	/* translators: 1: the name of who reacted, 2: an emoji */
	_x( '%1$s reacted with %2$s', 'A reaction: who, its emoji', 'evo-support' );
	__( 'You', 'evo-support' );
	/* translators: 1: the number of the request, 2: the email address of the visitor */
	__( 'Your question is now request %1$d. We email you at %2$s when there is news, and you find it under Your chats.', 'evo-support' );
	/* translators: %d: the number of the request */
	__( 'Your question is now request %d. Leave your email and we write to you when there is news.', 'evo-support' );
	/* translators: %d: the number of the request */
	__( 'It became request %d. Answers come here and by email.', 'evo-support' );
	/* translators: %d: the number of the request */
	__( 'You marked request %d solved', 'evo-support' );
	/* translators: %d: the number of the request */
	__( 'We marked request %d solved, as we did not hear from you', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the number of the request */
	__( '%1$s marked request %2$d solved', 'evo-support' );
	/* translators: %d: the number of the request */
	__( 'Request %d is solved', 'evo-support' );
	/* translators: %d: the number of the request */
	__( 'Request %d is open again', 'evo-support' );
	_x( 'Sent by email', 'How an answer in a ticket went', 'evo-support' );
	_x( 'Shown when they come back', 'How an answer in a ticket went', 'evo-support' );
	_x( 'Sent in the chat', 'How an answer in a ticket went', 'evo-support' );
	/* translators: 1: the number of the ticket, 2: the name of the visitor */
	_x( 'The site made this ticket %1$d, as %2$s left before anyone answered', 'An event in the inbox: the number, the visitor', 'evo-support' );
	/* translators: 1: the number of the ticket, 2: its priority, such as High, 3: what follows, such as waiting on Anna */
	_x( 'You made this ticket %1$d · %2$s · %3$s', 'An event in the inbox: the number, the priority, what follows', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the number of the ticket, 3: its priority, such as High, 4: what follows, such as waiting on Anna */
	_x( '%1$s made this ticket %2$d · %3$s · %4$s', 'An event in the inbox: a team member, the number, the priority, what follows', 'evo-support' );
	/* translators: 1: the number of the ticket, 2: an email address */
	_x( 'Ticket %1$d opened from an email to %2$s', 'An event in the inbox: the number, an address', 'evo-support' );
	/* translators: %d: the number of the ticket */
	_x( 'Ticket %d opened from an email', 'An event in the inbox, the number', 'evo-support' );
	/* translators: 1: the number of the ticket, 2: the name of a form, 3: the address of a page */
	_x( 'Ticket %1$d opened from the form %2$s, on %3$s', 'An event in the inbox: the number, a form, a page', 'evo-support' );
	/* translators: 1: the number of the ticket, 2: the name of a form */
	_x( 'Ticket %1$d opened from the form %2$s', 'An event in the inbox: the number, a form', 'evo-support' );
	/* translators: %d: the number of the ticket */
	_x( 'You opened ticket %d', 'An event in the inbox, the number', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the number of the ticket */
	_x( '%1$s opened ticket %2$d', 'An event in the inbox: a team member, the number', 'evo-support' );
	/* translators: 1: the name of a team member, 2: a priority, such as High, 3: a time */
	_x( 'Given to %1$s by the form · %2$s · due by %3$s', 'An event in the inbox: a team member, the priority, a time', 'evo-support' );
	/* translators: 1: the name of a team member, 2: a priority, such as High */
	_x( 'Given to %1$s by the form · %2$s', 'An event in the inbox: a team member, the priority', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Given to %s', 'An event in the inbox, a team member', 'evo-support' );
	/* translators: 1: a priority, such as High, 2: a time */
	_x( 'You set the priority to %1$s, so it is due by %2$s', 'An event in the inbox: the priority, a time', 'evo-support' );
	/* translators: 1: the name of a team member, 2: a priority, such as High, 3: a time */
	_x( '%1$s set the priority to %2$s, so it is due by %3$s', 'An event in the inbox: a team member, the priority, a time', 'evo-support' );
	/* translators: %s: a priority, such as High */
	_x( 'You set the priority to %s', 'An event in the inbox, the priority', 'evo-support' );
	/* translators: 1: the name of a team member, 2: a priority, such as High */
	_x( '%1$s set the priority to %2$s', 'An event in the inbox: a team member, the priority', 'evo-support' );
	/* translators: 1: a day, 2: the name of the visitor */
	_x( 'You snoozed it until %1$s. It comes back to Open then, or when %2$s writes.', 'An event in the inbox: a date, the visitor', 'evo-support' );
	/* translators: 1: the name of a team member, 2: a day, 3: the name of the visitor */
	_x( '%1$s snoozed it until %2$s. It comes back to Open then, or when %3$s writes.', 'An event in the inbox: a team member, a date, the visitor', 'evo-support' );
	_x( 'Its date came, so it is open again', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'You set it to Waiting on %s', 'An event in the inbox, the visitor', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the visitor */
	_x( '%1$s set it to Waiting on %2$s', 'An event in the inbox: a team member, the visitor', 'evo-support' );
	_x( 'You set it to Open, for the team to answer', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s set it to Open, for the team to answer', 'An event in the inbox, a team member', 'evo-support' );
	/* translators: %s: how the answer went, such as Sent by email */
	_x( '%s · solved by you', 'An event in the inbox: how the answer went', 'evo-support' );
	/* translators: 1: how the answer went, such as Sent by email, 2: the name of a team member */
	_x( '%1$s · solved by %2$s', 'An event in the inbox: how the answer went, a team member', 'evo-support' );
	/* translators: %s: how the answer went, such as Sent by email */
	_x( '%s · still open', 'An event in the inbox: how the answer went', 'evo-support' );
	/* translators: 1: how the answer went, such as Sent by email, 2: the name of the visitor */
	_x( '%1$s · waiting on %2$s', 'An event in the inbox: how the answer went, the visitor', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: a time, 3: a day */
	_x( 'Waiting on %1$s · reminded at %2$s · solved on %3$s with no answer', 'An event in the inbox: the visitor, a time, a date', 'evo-support' );
	/* translators: 1: the name of the visitor, 2: a time */
	_x( 'Waiting on %1$s · reminded at %2$s', 'An event in the inbox: the visitor, a time', 'evo-support' );
	_x( 'Closed by you · no email', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Closed by %s · no email', 'An event in the inbox, a team member', 'evo-support' );
	_x( 'Closed · no email', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( 'Solved by %s', 'An event in the inbox, the visitor', 'evo-support' );
	_x( 'Solved with no answer', 'An event in the inbox', 'evo-support' );
	_x( 'Solved by you', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Solved by %s', 'An event in the inbox, a team member', 'evo-support' );
	_x( 'Solved', 'An event in the inbox', 'evo-support' );
	/* translators: 1: who solved it, 2: the name of the visitor */
	_x( '%1$s · %2$s gets the last email, asking how the help was', 'An event in the inbox: who solved it, the visitor', 'evo-support' );
	/* translators: 1: who solved it, 2: the name of the visitor */
	_x( '%1$s · %2$s was asked how the help was', 'An event in the inbox: who solved it, the visitor', 'evo-support' );
	/* translators: %s: the name of the visitor */
	_x( '%s wrote again, so it is open again', 'An event in the inbox, the visitor', 'evo-support' );
	_x( 'You opened it again', 'An event in the inbox', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s opened it again', 'An event in the inbox, a team member', 'evo-support' );
	/* translators: %s: the name of a person */
	_x( 'Profile picture of %s', 'Messages List - Avatar Alt', 'evo-support' );
	_x( 'Not sent', 'Message Delivery Status Tooltip', 'evo-support' );
	_x( 'Waiting to send', 'Message Delivery Status Tooltip', 'evo-support' );
	_x( 'Sending...', 'Message Delivery Status Tooltip', 'evo-support' );
	_x( 'Seen', 'Message Delivery Status Tooltip', 'evo-support' );
	_x( 'Delivered', 'Message Delivery Status Tooltip', 'evo-support' );
	_x( 'Sent', 'Message Delivery Status Tooltip', 'evo-support' );
	__( 'Message is pinned', 'evo-support' );
	_x( 'Hide formatting', 'Composer formatting button tooltip', 'evo-support' );
	_x( 'Formatting', 'Composer formatting button tooltip', 'evo-support' );
	__( 'Record Video Message', 'evo-support' );
	__( 'Record Voice Message', 'evo-support' );
	/* translators: %d: how many characters */
	_x( 'Message is too long. Maximum allowed length is %d characters', 'Save button tooltip when over limit', 'evo-support' );
	/* translators: %d: how many characters */
	_x( 'Message is too long. Maximum allowed length is %d characters', 'Send button tooltip when over limit', 'evo-support' );
	_x( 'Save Message', '"Edit message" button tooltip', 'evo-support' );
	_x( 'Attachment', 'Conversation info panel', 'evo-support' );
	/* translators: %s: how many megabytes */
	_x( 'Exceeds maximum size of %s MB', 'Native uploader: rejected oversized file', 'evo-support' );
	_x( 'Upload failed', 'File Uploader', 'evo-support' );
	_x( 'Ready', 'Native uploader: chip uploaded label', 'evo-support' );
	/* translators: %s: a number */
	_x( 'Uploading… %s%%', 'Native uploader: chip uploading label', 'evo-support' );
	/* translators: %s: the name of a file */
	_x( 'Preview %s', 'Native uploader: chip preview button', 'evo-support' );
	_x( 'Remove file', 'File Uploader', 'evo-support' );
	_x( 'Drop your files here', 'File Uploader', 'evo-support' );
	_x( 'Download', 'Lightbox', 'evo-support' );
	_x( 'Close', 'Lightbox', 'evo-support' );
	_x( 'Previous', 'Lightbox', 'evo-support' );
	_x( 'Next', 'Lightbox', 'evo-support' );
	_x( 'Leave', 'Call Shortcuts', 'evo-support' );
	_x( 'Camera', 'Media Inputs', 'evo-support' );
	_x( 'More', 'Call Controls', 'evo-support' );
	_x( 'Collapse', 'Call Controls', 'evo-support' );
	_x( 'Dismiss', 'Call Controls', 'evo-support' );
	_x( 'Default', 'Media Inputs', 'evo-support' );
	_x( 'Live', 'Call Devices', 'evo-support' );
	_x( 'Background', 'Call Effects', 'evo-support' );
	_x( 'None', 'Call Effects', 'evo-support' );
	_x( 'Blur', 'Call Effects', 'evo-support' );
	_x( 'Edge', 'Call Effects', 'evo-support' );
	_x( 'Soft', 'Call Effects', 'evo-support' );
	_x( 'Light', 'Call Effects', 'evo-support' );
	_x( 'Stop', 'Call Devices', 'evo-support' );
	_x( 'Test', 'Call Devices', 'evo-support' );
	_x( 'Blocked', 'Call Devices', 'evo-support' );
	/* translators: %s: the name of who you are in a call with */
	_x( '%s sees you', 'Call Devices', 'evo-support' );
	_x( 'Only you see this', 'Call Devices', 'evo-support' );
	_x( 'Preview', 'Call Devices', 'evo-support' );
	_x( 'Speaker', 'Media Inputs', 'evo-support' );
	_x( 'Done', 'Call Devices', 'evo-support' );
	__( 'Uploaded', 'evo-support' );
	_x( 'Answer', 'Private Call Screen', 'evo-support' );
	_x( 'Cancel', 'Private Call Screen', 'evo-support' );
	__( 'Your chats', 'evo-support' );
	/* translators: 1: names, 2: the last name of the list */
	_x( '%1$s or %2$s', 'Two names, either of them', 'evo-support' );
	/* translators: 1: the title of a help article, 2: the names of team members online */
	_x( 'Ask me anything about “%1$s”, or I can bring in %2$s.', 'The assistant, in a chat begun from a help article: its title, team members online', 'evo-support' );
	/* translators: %s: the title of a help article */
	_x( 'Ask me anything about “%s”, or I can take a message for the team.', 'The assistant, in a chat begun from a help article: its title', 'evo-support' );
	/* translators: %s: the name of the assistant */
	_x( '%s, and the team when you need it', 'The header after Something else: the assistant', 'evo-support' );
	_x( 'Away now, the team is here', 'The header, the member who has the chat is away', 'evo-support' );
	/* translators: %s: the first name of a team member */
	_x( 'The assistant, %s is a click away', 'The header, a member online', 'evo-support' );
	/* translators: %s: the first name of who closed the chat */
	_x( '%s closed the chat', 'The header of a closed chat', 'evo-support' );
	/* translators: %s: a time */
	_x( 'Away now, back at %s', 'The header, a time', 'evo-support' );
	/* translators: %s: when the team is back, such as tomorrow at 9:00 */
	_x( 'Away now, back %s', 'The header, when the team is back: tomorrow at 9:00', 'evo-support' );
	__( 'We are away now, we reply by email', 'evo-support' );
	/* translators: %s: the names of team members */
	_x( '%s are online', 'The header, names', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of another, 3: how many more */
	_n( '%1$s, %2$s and %3$d more are online', '%1$s, %2$s and %3$d more are online', 1, 'evo-support' );
	__( 'Live chat', 'evo-support' );
	__( 'Back to the choice', 'evo-support' );
	__( 'Back to your chats', 'evo-support' );
	__( 'Turn the sound of replies off', 'evo-support' );
	__( 'Turn the sound of replies on', 'evo-support' );
	__( 'Back to the corner', 'evo-support' );
	__( 'Fold the chat to see the page', 'evo-support' );
	__( 'Reconnecting… Your messages go once it is back', 'evo-support' );
	__( 'Sign in to continue this chat.', 'evo-support' );
	__( 'The chat could not load.', 'evo-support' );
	/* translators: %s: a first name */
	_x( 'Hi %s', 'Greeting on the panel home, a first name', 'evo-support' );
	__( 'Hi', 'evo-support' );
	/* translators: %s: the names of team members */
	_n( '%s usually answers in a few minutes.', '%s usually answer in a few minutes.', 1, 'evo-support' );
	__( 'The team is away now. Write to us and we reply by email.', 'evo-support' );
	__( 'Start a new chat', 'evo-support' );
	__( 'Requests you sent by email or by a form are here too.', 'evo-support' );
	__( 'Writing in a closed chat starts a new one.', 'evo-support' );
	__( 'Writing in a closed chat opens it again.', 'evo-support' );
	__( 'New answer', 'evo-support' );
	/* translators: %s: when the team is back, such as tomorrow at 9:00 */
	_x( 'the team is back %s', 'A department after its assistant: when the team is back', 'evo-support' );
	__( 'the team is away', 'evo-support' );
	/* translators: %s: when it is back, such as tomorrow at 9:00 */
	_x( 'Back %s', 'A department closed: when it is back, as tomorrow at 9:00', 'evo-support' );
	/* translators: 1: the name of the assistant, 2: who of the team answers, as the team is away */
	_x( '%1$s (AI) answers first, %2$s', 'A department in the form: its assistant, then the team', 'evo-support' );
	/* translators: 1: the name of the assistant, 2: who of the team answers, as the team is away */
	_x( '%1$s (AI) answers now, %2$s', 'A department: its assistant, then the team', 'evo-support' );
	/* translators: %s: the name of the assistant */
	_x( '%s finds the right person for it', 'Something else: the assistant', 'evo-support' );
	/* translators: %s: the name of the assistant */
	__( '%s (AI) answers right away.', 'evo-support' );
	__( 'So the right people answer you.', 'evo-support' );
	__( 'Write now and we answer then', 'evo-support' );
	__( 'Your earlier chats are under Chat, after this one.', 'evo-support' );
	__( 'Pick what it is about, and fill in your name and an email to start.', 'evo-support' );
	__( 'Fill in your name and an email to start.', 'evo-support' );
	__( 'Pick what it is about, and fill in your name to start.', 'evo-support' );
	__( 'Fill in your name to start.', 'evo-support' );
	__( 'Pick what it is about, and fill in an email to start.', 'evo-support' );
	__( 'Fill in an email to start.', 'evo-support' );
	__( 'Pick what it is about to start.', 'evo-support' );
	__( 'The chat could not start. Try again.', 'evo-support' );
	__( 'This address looks wrong. Check it and send it again.', 'evo-support' );
	__( 'Before we start', 'evo-support' );
	/* translators: %s: the name of the assistant */
	__( '%s (AI) answers first, and the team can answer by email if you leave.', 'evo-support' );
	__( 'So the right people answer you, and can answer by email if you leave.', 'evo-support' );
	/* translators: %s: the names of team members */
	_x( 'So %s know who they are talking to, and can answer by email if you leave.', 'Names of the team', 'evo-support' );
	__( 'So the team knows who they are talking to, and can answer by email if you leave.', 'evo-support' );
	__( 'Your name', 'evo-support' );
	__( 'Your email', 'evo-support' );
	__( 'Keep it as typed', 'evo-support' );
	__( 'Your name and email are asked once.', 'evo-support' );
	__( 'Asked once. Next time the chat starts at once.', 'evo-support' );
	/* translators: %s: a time */
	_x( 'Hi, the team is back at %s. I can answer most questions now, or take a message for them.', 'The assistant greeting while the team is away, a time', 'evo-support' );
	/* translators: %s: when the team is back, such as tomorrow at 9:00 */
	_x( 'Hi, the team is back %s. I can answer most questions now, or take a message for them.', 'The assistant greeting while the team is away: tomorrow at 9:00', 'evo-support' );
	__( 'Hi, the team is away right now. I can answer most questions, or take a message for them.', 'evo-support' );
	__( 'A new chat. The team is away now', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'A new chat. %s is online', 'A new chat, a team member', 'evo-support' );
	/* translators: %s: the names of team members */
	_x( 'A new chat. %s are online', 'A new chat, names of the team', 'evo-support' );
	__( 'Hi, ask me anything, and I will bring in the team whenever you like.', 'evo-support' );
	__( 'Talk to a person', 'evo-support' );
	__( 'Leave a message for the team', 'evo-support' );
	__( 'That answers it', 'evo-support' );
	__( 'This answered my question', 'evo-support' );
	__( 'I need a person', 'evo-support' );
	__( 'The team is away right now. Your messages wait for them here.', 'evo-support' );
	__( 'The chat is closed. Write to start a new one.', 'evo-support' );
	__( 'The chat is closed. Write to open it again.', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'In a call with %s', 'The header, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s is calling you', 'The header, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Call %s', 'The strip under the header, a team member', 'evo-support' );
	_x( 'Call', 'The strip under the header: a voice call', 'evo-support' );
	_x( 'Video', 'The strip under the header: a video call', 'evo-support' );
	__( 'Share your screen in a call', 'evo-support' );
	_x( 'Share screen', 'The strip under the header: a call to share the screen', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Call with %s', 'The call, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s is calling', 'A call ringing, a team member', 'evo-support' );
	/* translators: %s: the name of the site */
	_x( 'Video call from %s', 'A call ringing, the site', 'evo-support' );
	/* translators: %s: the name of the site */
	_x( 'Voice call from %s', 'A call ringing, the site', 'evo-support' );
	__( 'Ringing', 'evo-support' );
	__( 'Accept', 'evo-support' );
	__( 'Accept with video', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Calling %s…', 'The call bar, a team member', 'evo-support' );
	__( 'Calling the team…', 'evo-support' );
	__( 'End the call', 'evo-support' );
	/* translators: 1: what you share, such as this tab or a window, 2: the name of a team member */
	_x( 'You are sharing %1$s with %2$s', 'The sharing bar: what, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Share your screen with %s', 'A team member, the visitor called to share', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s asks to see your screen', 'A team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s sees only what you choose: this tab, a window or your whole screen. You can stop at any time.', 'A team member', 'evo-support' );
	__( 'Share your screen', 'evo-support' );
	/* translators: %s: the name of a file */
	_x( '%s cannot be sent.', 'A file name', 'evo-support' );
	/* translators: 1: the name of a file, 2: its size, such as 12 MB, 3: how many megabytes */
	_x( '%1$s is %2$s. Files up to %3$d MB can be sent.', 'A file name, its size, the largest size', 'evo-support' );
	/* translators: %s: the name of a file */
	_x( '%s cannot be sent. Only pictures and documents can be sent here.', 'A file name', 'evo-support' );
	/* translators: %s: the name of a file */
	_x( '%s cannot be sent. Only pictures can be sent here.', 'A file name', 'evo-support' );
	/* translators: %s: the name of a file */
	_x( '%s cannot be sent. Only documents can be sent here.', 'A file name', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Hidden from %s', 'A badge on a part of the page a team member cannot see', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s is guiding you', 'The header and the strip, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s sees this page', 'The header and the strip, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s asks to see this page with you', 'An ask in the chat, a team member', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the site */
	_x( '%1$s sees this page of %2$s as you do, and nothing else on your phone. Card and password fields stay hidden from %1$s.', 'An ask in the chat: a team member, the site', 'evo-support' );
	/* translators: 1: the name of a team member, 2: the name of the site */
	_x( '%1$s sees this page of %2$s as you do, and nothing else on your computer. Card and password fields stay hidden from %1$s.', 'An ask in the chat: a team member, the site', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Show %s', 'A button: let a team member see the page', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s asks to click and type for you', 'An ask, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'You see everything %s does. Touch the page to take it back.', 'An ask, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'You see everything %s does. Click or type on the page to take it back.', 'An ask, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Let %s', 'A button: let a team member click and type on the page', 'evo-support' );
	/* translators: %s: the last message */
	_x( 'You: %s', 'The chat bar, the last message', 'evo-support' );
	/* translators: 1: the name of who wrote, 2: the last message */
	_x( '%1$s: %2$s', 'The chat bar: who wrote, the last message', 'evo-support' );
	__( 'Take back', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Open the chat with %s', 'The chat bar, a team member', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Chat with %s', 'The chat bar, a team member', 'evo-support' );
	__( 'The assistant answers first, the team replies by email', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'The assistant answers first, %s is here too', 'The Help tab, a team member online', 'evo-support' );
	/* translators: %s: the names of team members */
	_x( 'The assistant answers first, %s are here too', 'The Help tab, team members online', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( '%s is here to answer', 'The Help tab, a team member online', 'evo-support' );
	/* translators: %s: the names of team members */
	_x( '%s are here to answer', 'The Help tab, team members online', 'evo-support' );
	/* translators: 1: the name of a category, 2: a day */
	_x( '%1$s · updated %2$s', 'An article: its category, the day it was updated', 'evo-support' );
	/* translators: %s: a day */
	_x( 'Updated %s', 'An article: the day it was updated', 'evo-support' );
	__( 'Was this helpful?', 'evo-support' );
	__( 'Yes', 'evo-support' );
	__( 'No', 'evo-support' );
	__( 'Thanks, glad it helped.', 'evo-support' );
	__( 'Thanks, the team will make it clearer. Ask below and we answer now.', 'evo-support' );
	__( 'What was missing?', 'evo-support' );
	__( 'Thanks. The team sees this beside the article, and fixes what was missing.', 'evo-support' );
	__( 'Ask about this article', 'evo-support' );
	__( 'Popular', 'evo-support' );
	__( 'No article matches yet', 'evo-support' );
	__( 'How can we help?', 'evo-support' );
	__( 'Help could not load. Try again.', 'evo-support' );
	/* translators: %s: what the visitor searched for */
	_x( 'Ask the assistant: “%s”', 'The Help tab, what the visitor searched', 'evo-support' );
	/* translators: %s: what the visitor searched for */
	_x( 'Ask in the chat: “%s”', 'The Help tab, what the visitor searched', 'evo-support' );
	__( 'It answers from our help and your orders', 'evo-support' );
	__( 'The team answers in the chat, or by email', 'evo-support' );
	__( 'Chat with us', 'evo-support' );
	__( 'Start', 'evo-support' );
	__( 'All help articles', 'evo-support' );
	__( 'Chat sections', 'evo-support' );
	/* translators: %s: a time */
	_x( 'today at %s', 'When the team is back', 'evo-support' );
	/* translators: 1: a day of the week, 2: a time */
	_x( 'on %1$s at %2$s', 'When the team is back: a weekday, a time', 'evo-support' );
	/* translators: 1: a day, 2: a day */
	_x( '%1$s to %2$s', 'Office hours: from one day to another', 'evo-support' );
	/* translators: 1: days, such as Monday to Friday, 2: a time, 3: a time */
	_x( '%1$s %2$s to %3$s', 'Office hours: the days, from a time, to a time', 'evo-support' );
	/* translators: %s: office hours */
	_x( '%s, in your time', 'Office hours, written in the visitor time', 'evo-support' );
	__( 'Invitation to chat', 'evo-support' );
	_x( 'AI', 'A badge: the assistant', 'evo-support' );
	/* translators: %s: the name of the site */
	_x( '%s, answers at once', 'An invitation from the assistant: the site', 'evo-support' );
	/* translators: %s: the name of the site */
	_x( '%s, online now', 'An invitation from a team member: the site', 'evo-support' );
	__( 'Close the invitation', 'evo-support' );
	/* translators: %s: the name of a team member */
	_x( 'Reply to %s', 'An invitation: the team member', 'evo-support' );
	__( 'Tick the box about the privacy policy to start the chat.', 'evo-support' );
	/* translators: %s: the name of a field */
	_x( '%s takes a number.', 'A field of a form', 'evo-support' );
	/* translators: %s: the name of a field */
	_x( '%s is needed to start the chat.', 'A field of the pre-chat form', 'evo-support' );
	__( 'privacy policy', 'evo-support' );
	__( 'Waiting on you', 'evo-support' );
	__( 'Solved', 'evo-support' );
	/* translators: %d: the number of a request */
	__( 'Request %d', 'evo-support' );
	/* translators: %s: the last message */
	__( 'You: %s', 'evo-support' );
	/* translators: 1: the name of who wrote, 2: the last message */
	__( '%1$s: %2$s', 'evo-support' );
	__( 'Write to open it again', 'evo-support' );
	/* translators: %s: the first name of a team member */
	__( 'Write to %s', 'evo-support' );
	__( 'Write to the team', 'evo-support' );
	/* translators: %s: the name of a team member */
	__( '%s asked you something. Answer here or by email.', 'evo-support' );
	__( 'The team asked you something. Answer here or by email.', 'evo-support' );
	__( 'Writing here starts a new chat.', 'evo-support' );
	__( 'Writing here opens it again.', 'evo-support' );
	/* translators: %d: how many days */
	_n( 'Writing here opens it again for %d day.', 'Writing here opens it again for %d days.', 1, 'evo-support' );
	/* translators: %s: the name of a team member */
	__( '%s answers here and by email.', 'evo-support' );
	__( 'The team answers here and by email.', 'evo-support' );
	/* translators: 1: the number of a request, 2: its state, such as Open */
	__( 'Request %1$d · %2$s', 'evo-support' );
	__( 'I am all set', 'evo-support' );
	__( 'Loading…', 'evo-support' );
	__( 'A new chat', 'evo-support' );
	__( 'Write a message, and the team answers here.', 'evo-support' );
	__( 'Cancel this request', 'evo-support' );
	_x( 'Not sent', 'A message that could not be sent', 'evo-support' );
	/* translators: %s: a time */
	_x( '%s · by email', 'A message that came by email, its time', 'evo-support' );
	_x( 'Sources of this answer', 'The sources of an answer', 'evo-support' );
	__( 'Where should the team reply?', 'evo-support' );
	/* translators: %s: the names of team members */
	_x( '%s will answer when they are back, here and by email.', 'Names of the team', 'evo-support' );
	__( 'The team will answer when they are back, here and by email.', 'evo-support' );
	__( 'you@example.com', 'evo-support' );
	__( 'Send it to the team', 'evo-support' );
	__( 'Rate the help', 'evo-support' );
	__( 'Skip the rating', 'evo-support' );
	/* translators: %s: the name of who closed the chat */
	_x( 'How was the help from %s?', 'The rating, who closed the chat', 'evo-support' );
	__( 'Anything to add?', 'evo-support' );
	__( 'What could be better?', 'evo-support' );
	__( 'Skip', 'evo-support' );
	/* translators: %s: the name of who closed the chat */
	_x( 'Thanks, %s sees your answer', 'After the rating, who closed the chat', 'evo-support' );
	__( ', with your note', 'evo-support' );
	__( 'It could not be sent. Check your connection and try again.', 'evo-support' );
	/* translators: %s: the number of a request, such as #12 */
	_x( 'Request %s', 'The number of a request', 'evo-support' );
	__( 'See your request', 'evo-support' );
	__( 'Send another', 'evo-support' );
	__( 'The form could not load.', 'evo-support' );
	/* translators: %s: a day */
	__( 'by email on %s', 'evo-support' );
	/* translators: %s: a day */
	__( 'from a form on %s', 'evo-support' );
	/* translators: %s: a day */
	__( 'from the team on %s', 'evo-support' );
	/* translators: %s: a day */
	__( 'from a chat on %s', 'evo-support' );
	/* translators: %s: the first name of a team member */
	__( '%s has it', 'evo-support' );
	__( 'All requests', 'evo-support' );
	__( 'What you sent by email, by a form, or from a chat that became a request. Your chats are in the chat on every page.', 'evo-support' );
	__( 'No requests yet.', 'evo-support' );
	__( 'Support requests', 'evo-support' );
	__( 'Request', 'evo-support' );
	__( 'Updated', 'evo-support' );
	__( 'Check the email address.', 'evo-support' );
	__( 'That did not go through. Try again.', 'evo-support' );
	__( 'Breadcrumb', 'evo-support' );
	__( 'Write the email you sent your requests from. We send a link that opens them all, for one hour.', 'evo-support' );
	__( 'Check your email', 'evo-support' );
	/* translators: %s: an email address */
	__( 'If %s has requests here, a link to them is on its way. It works for one hour, on this device or any other.', 'evo-support' );
	__( 'Use another email', 'evo-support' );
	__( 'Send me a link', 'evo-support' );
	__( 'Signed in? Your requests are in My account, with no link.', 'evo-support' );
	__( 'A new question?', 'evo-support' );
	/* translators: %s: the support address */
	__( 'Ask in the chat, or write to %s.', 'evo-support' );
	__( 'Ask in the chat.', 'evo-support' );
	__( 'The requests could not load. Try again.', 'evo-support' );
	/* translators: %s: the address of the website, such as kettlepro.example */
	__( 'Evo Support is on %s', 'evo-support' );
	__( 'Send a test message', 'evo-support' );
	__( 'Only you see this, because you opened the page from Settings. Visitors see the chat as usual.', 'evo-support' );
	__( 'Test message sent. It is in the inbox now, marked Test, and closes itself in an hour.', 'evo-support' );
	_x( '(optional)', 'Form field', 'evo-support' );
	_x( 'Choose files', 'Form field of files', 'evo-support' );
	_x( 'or drop them here', 'Form field of files: after Choose files', 'evo-support' );
	_x( 'Choose one', 'Form field: the first line of a dropdown', 'evo-support' );
	_x( 'Other', 'Form field: the answer Other of a choice, with a line to type', 'evo-support' );
	_x( 'Other, in your words', 'Form field: the line of the answer Other', 'evo-support' );
	_x( 'Your answer', 'Form field: the line of the answer Other, before anything is typed', 'evo-support' );
	_x( 'Search the answers', 'Form field of many answers', 'evo-support' );
	_x( 'No answers match', 'Form field of many answers: the search found none', 'evo-support' );
	/* translators: %d: how many answers */
	_nx( '%d chosen', '%d chosen', 1, 'Form field of many answers: how many are ticked', 'evo-support' );
	_x( 'First name', 'Form field of a name', 'evo-support' );
	_x( 'Last name', 'Form field of a name', 'evo-support' );
	_x( 'Choose a country', 'Form field of a country', 'evo-support' );
	_x( 'Street and number', 'Form field of an address', 'evo-support' );
	_x( 'City', 'Form field of an address', 'evo-support' );
	_x( 'ZIP code', 'Form field of an address', 'evo-support' );
	_x( 'Postal code', 'Form field of an address', 'evo-support' );
	_x( 'Postcode', 'Form field of an address', 'evo-support' );
	_x( 'State', 'Form field of an address', 'evo-support' );
	_x( 'Province', 'Form field of an address', 'evo-support' );
	_x( 'County', 'Form field of an address', 'evo-support' );
	_x( 'Region', 'Form field of an address', 'evo-support' );
	_x( 'Country', 'Form field of an address', 'evo-support' );
	/* translators: 1: how many stars are chosen, 2: how many stars there are */
	_nx( '%1$d star of %2$d', '%1$d stars of %2$d', 1, 'Form field of a rating', 'evo-support' );
	_x( 'Agree to send', 'Form error: a box to agree to, not ticked', 'evo-support' );
	_x( 'Add a file', 'Form error: a field of files, none added', 'evo-support' );
	_x( 'Choose an answer', 'Form error: a choice, none picked', 'evo-support' );
	_x( 'Fill this in', 'Form error: a field left empty', 'evo-support' );
	/* translators: %d: how many characters */
	_nx( 'Write at least %d character', 'Write at least %d characters', 1, 'Form error', 'evo-support' );
	/* translators: %d: how many characters */
	_nx( 'Write at most %d character', 'Write at most %d characters', 1, 'Form error', 'evo-support' );
	/* translators: %s: a number */
	_x( 'The lowest is %s', 'Form error: a number under the lowest', 'evo-support' );
	/* translators: %s: a number */
	_x( 'The highest is %s', 'Form error: a number over the highest', 'evo-support' );
	/* translators: %d: how many answers */
	_nx( 'Choose at least %d answer', 'Choose at least %d answers', 1, 'Form error', 'evo-support' );
	/* translators: %d: how many answers */
	_nx( 'Choose at most %d answer', 'Choose at most %d answers', 1, 'Form error', 'evo-support' );
	_x( 'Use letters only', 'Form error', 'evo-support' );
	_x( 'Use numbers only', 'Form error', 'evo-support' );
	_x( 'Check the postcode', 'Form error', 'evo-support' );
	_x( 'Check how this is written', 'Form error: an answer not in the shape asked', 'evo-support' );
	_x( 'Check the address, it does not look like an email', 'Form error', 'evo-support' );
	_x( 'Check the number, with its country code if it is not local', 'Form error', 'evo-support' );
	_x( 'Check the address of the website', 'Form error', 'evo-support' );
	_x( 'Write a number', 'Form error', 'evo-support' );
	_x( 'Choose a day', 'Form error', 'evo-support' );
	_x( 'Choose a time', 'Form error', 'evo-support' );
	_x( 'Choose one of the answers', 'Form error', 'evo-support' );
	_x( 'Choose a rating', 'Form error', 'evo-support' );
	_x( 'Choose a number on the scale', 'Form error', 'evo-support' );
	_x( 'A file did not go up, add it again', 'Form error', 'evo-support' );
	/* translators: %d: how many files */
	_nx( 'Add at most %d file', 'Add at most %d files', 1, 'Form error', 'evo-support' );
	_x( 'Check this answer', 'Form error: any other', 'evo-support' );
	/* translators: 1: the number of this step, 2: how many steps */
	_x( 'Step %1$d of %2$d', 'Form steps', 'evo-support' );
	/* translators: %s: the name of the next page */
	_x( 'Next: %s', 'Form steps: the name of the next page', 'evo-support' );
	_x( 'Last step', 'Form steps', 'evo-support' );
	/* translators: %d: how many answers */
	_nx( '%d answer needs a look before sending', '%d answers need a look before sending', 1, 'Form errors: their summary', 'evo-support' );
	_x( 'Agreement', 'Form errors: a box to agree to, in the summary', 'evo-support' );
	_x( 'Thank you, we have your answers', 'Form: after sending', 'evo-support' );
	_x( 'Back', 'Form: the button to the page before', 'evo-support' );
	_x( 'Send', 'Form: the button that sends it', 'evo-support' );
	_x( 'Next', 'Form: the button to the next page', 'evo-support' );
	_x( 'Your name', 'Visitor form', 'evo-support' );
	_x( 'Your email', 'Visitor form', 'evo-support' );
	_x( '(optional)', 'Visitor form', 'evo-support' );
}
