=== Evo Support - Live Chat, AI Chatbot and Helpdesk ===
Contributors: wordplus
Tags: live chat, chatbot, helpdesk, support ticket, knowledge base
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free live chat, AI chatbot and helpdesk for WordPress and WooCommerce: an inbox in wp-admin, support tickets, a knowledge base and a help center.

== Description ==

**Evo Support is a free live chat plugin for WordPress with a helpdesk built in.** Visitors write to you from a chat bubble on any page. Your team answers from one inbox inside wp-admin, where chats, support tickets and emails meet. An AI chatbot can answer first from your knowledge base, and a help center at /help/ lets visitors find answers on their own.

It runs on your own WordPress site: chats, visitors and articles stay in your database, files in your uploads folder or a storage of your own, and you can add as many team members as you need.

**[Live demo](https://www.evo-support.com/demo/)** · **[Documentation](https://www.evo-support.com/docs/)** · **[Pricing](https://www.evo-support.com/pricing/)**

= Live chat on every page =

* **A chat bubble in your colour**, icon and corner, with the faces of your team. Light or dark, and right to left.
* **Guests chat without an account**, signed-in users as themselves, and a pre-chat form can ask for a name and an email first.
* **Files and pictures** go both ways.
* **When nobody is online**, the chat asks for an email, and your answer goes by email and comes back into the chat.
* **Invitations to chat**, from a team member in one click or by rules such as the page, the cart or a visitor about to leave.

= A helpdesk inside wp-admin =

* **One inbox for the whole team**: unanswered, mine, unassigned and closed, with search and assignments.
* **Support tickets** with a number, a priority, a time to answer by and snooze. Any chat can become one.
* **Email to ticket.** New emails to your support address open tickets, and replies land in the same conversation, over IMAP or from Mailgun, Postmark, SendGrid or Amazon SES.
* **A Spam folder** for what your mail service flags. Newsletters, bounces and automatic replies stay out of the inbox.
* **Visitors on your site now**, with every page of their visit, where they came from and what is in their cart.
* **Departments** such as Sales and Support, each with its own team, office hours, assistant and knowledge bases.
* **Your other websites**, with or without WordPress, in the same inbox with one line of code.
* **Saved replies and private notes**, notifications by sound, browser and email, and a Support agent role.

= An AI chatbot that knows your business =

* **The AI assistant answers first** and hands the chat to a person when the visitor asks or when it has no answer.
* **Bring your own key** for OpenAI, Anthropic, Google Gemini or 10 more AI services, or a model server of your own such as Ollama. Evo Support counts what each assistant spends.
* **It answers from your knowledge base**: articles, questions with answers, your posts, pages and products, PDF and Word files, and other websites read by llms.txt or sitemap.
* **Several assistants**, each with its own voice, languages, topics it never answers and a monthly spend limit.
* **Tools from MCP servers** you connect, such as a booking system, with your team approving anything that changes data.

= Knowledge base and help center =

* **Articles in the block editor**, public for visitors or private for the assistant and the team.
* **A help center at /help/** in your own theme, with search and categories, and the same articles in the Help tab of the chat.
* **What visitors searched for and did not find**, so you know which article to write next.

= Forms that open tickets =

Build contact and support forms field by field, with pages, conditions and file uploads, and place them with a block, a shortcode or as a tab of the chat. Each form sent opens a ticket, a chat or a note. Forms work without JavaScript and are built for WCAG 2.2 AA.

= WooCommerce customer service =

The inbox shows the customer, their orders and their cart beside the chat, the assistant looks up orders and products, and customers follow their requests in My account. Other plugins add their own cards and tools through the same API.

= Claude and ChatGPT in your inbox =

Connect Claude, ChatGPT, Claude Code or Codex over MCP (WordPress 6.9 and later). Each agent works as the team member who connected it, with only what that member allowed. An agent that may write drafts but not reply sends nothing: a person reads, changes and sends each draft.

= Private by design =

IP addresses are kept for 30 days, for the days you choose, or not at all, and locations come from Cloudflare or a database on your own site. Visitors who are browsing can be shown to the team only after they agree in your cookie banner, through the WP Consent API. Export and Erase Personal Data cover chats, visits and form entries, and every word is translatable.

= With WordPlus Cloud =

WordPlus Cloud is a service of WordPlus. Its own plugin, also named WordPlus Cloud, comes from your WordPlus Cloud account and connects your site to it once for every WordPlus plugin on it. With it, Evo Support gets what runs on its servers: **live delivery** of messages, typing and reads, **calls** by voice or video, **screen sharing**, **guiding on the page** and **push** to your team. Evo Support → Upgrade shows its plans.

== Installation ==

1. In wp-admin, open Plugins → Add New Plugin, search for Evo Support and click Install Now. Or upload its folder to `/wp-content/plugins/`.
2. Activate it. The chat bubble shows on your site right away.
3. Open **Evo Support → Inbox**. Get started there walks you through your team, the bubble, the AI assistant and your first article, as does the [Getting started guide](https://www.evo-support.com/docs/getting-started/).
4. For live delivery, calls and push, see the plans under **Evo Support → Upgrade**. The WordPlus Cloud plugin then comes from your WordPlus Cloud account: upload it under Plugins → Add New Plugin → Upload Plugin and activate it beside this one.

== Frequently Asked Questions ==

= Is Evo Support free? =

Yes. The chat, the inbox, the AI assistants, the help center and everything else in this plugin work with any number of team members, and nothing in it waits for a key or a payment. WordPlus Cloud is a service of WordPlus, and its own plugin, also named WordPlus Cloud, adds live delivery and typing, calls with visitors, screen sharing, guiding on the page and push, which run on its servers. Its plans are under Evo Support → Upgrade and on www.wordplus.cloud.

= Where are chats and customer data stored? =

On your site: chats, messages, visitors and files are in its database and its uploads folder, or in a storage of your own if you set one up. With live delivery, WordPlus Cloud carries the messages sealed with keys that never leave your site, and keeps none of them.

= Can visitors chat without an account? =

Yes. A guest is known by a visitor number their browser keeps, and a pre-chat form can ask for their name and email first. A visitor who is signed in chats as their WordPress account.

= Can I add a pre-chat form? =

Yes, in Settings → Forms → Before a chat. The name and email come first, then any question a form can ask except files, which the chat takes on its own. The answers open the chat as its first card, for the team to read.

= What happens when nobody is online? =

The chat says so and asks for an email once a visitor writes, so your answer can reach them by email. Or the AI assistant answers first and leaves a message for the team, as you choose in Settings.

= How does the help center work? =

The articles of your public knowledge bases become a help center at /help/, or an address you choose, in your own theme, with search, categories and "Was this helpful?". Articles are written in the block editor, and your theme, search engines and SEO plugins treat them like any other post. The Help tab of the chat searches the same articles and the pages those bases read, of your site and of other websites, each opening the page itself. A private base is never shown to visitors. The list of articles in wp-admin shows how helpful visitors found each one and what they searched for and did not find.

= How do invitations work? =

A team member invites anyone who is browsing in one click, from Visitors on the site. Rules invite by the page, the time on it, the cart, where the visitor came from, the country, the device, being about to leave and more.

= How do replies by email come back into the chat? =

The site reads them from your mailbox over IMAP with TLS, about once a minute and with each refresh of an open inbox, taking only the replies to its own emails and leaving everything else as it was. Or a mail service on your own account (Mailgun, Postmark, SendGrid, Amazon SES, SparkPost or Cloudflare Email Routing) posts each email to your site. A Gmail mailbox takes an app password, which sends the answers too.

= Can each address send its answers its own way? =

Yes. Each address picks how its answers go out: its own mailbox, any SMTP server (Amazon SES, Brevo, Postmark, SendGrid, Mailgun, SMTP2GO, Zoho and Google filled in), the API of Amazon SES, Mailgun, Postmark or SendGrid, or the mail of your site. An answer that cannot go out waits and says so, with one button to send it with the mail of your site. Every email sent is in its log, with whether it was delivered, and opened where Opens is on (opens are approximate).

= Can new emails to my support address become tickets? =

Yes, in Settings → Email: from the mailbox that brings in replies, or your mail provider. Each new email opens a ticket from its sender, with its subject, its files and the people it was also sent to. Newsletters, lists, automatic replies and bounces stay in your mailbox. What your mail service marks as spam or files in the Junk folder, newsletters among it, what fails DMARC, too many from one address and blocked senders wait in the Spam folder of the inbox, where you read each one and open a ticket from it, for a year or the days you choose. A ticket or chat that got in anyway you mark as spam: it moves there too, and new emails from its sender go there from then on, until you say it is not spam. The mail server fills in from the DNS of your domain, and answers come from your support address once a test email passes.

= How do support tickets work? =

A ticket is a conversation that takes longer: the same thread with a number, a priority, a time to answer by in your office hours, snooze and solved. The team makes a chat a ticket or writes a new one to any address, and the site makes one of a chat nobody answered when the visitor left their email (Settings → Tickets). Visitors follow it as a request in the chat, by email with the number in the subject, at /help/requests/ and in My account of WooCommerce, and solve it themselves with I am all set. A guest opens their requests with a link sent to their email, good for one hour. A ticket waiting on the visitor is reminded once after 3 days and solved after 7, as you choose. A member gets an email when a ticket is given to them and when one is overdue.

= Can I build contact and support forms? =

Yes, in Settings → Forms, from a template or empty: drag in any field (text, choices with Other, name, address, country, rating, scale, date, files, a WooCommerce order or product and more), split them into pages, and show a field, a page or a jump by earlier answers. Rules set the department, priority, member and tags, and a sending becomes a ticket, a chat or a note. Earlier versions, export and import are kept. Place one with the block Evo Support form or `[evo_support_form id="contact-us"]`, or offer it as a tab of the chat. Entries can be searched, opened and exported as a CSV. Spam is stopped by a hidden field, the time it took, links, blocked words and an optional captcha, and a held sending waits 30 days for Not spam. It works without JavaScript and is built for WCAG 2.2 AA: every field labelled, errors named and linked to their field, the form and the builder used by keyboard alone.

= Can the chat be on my other websites? =

Yes, in Settings → Websites: add a website with its addresses and put its one line of code on its pages, with or without WordPress. Each website has its own name, look, departments and pause, and its chats come into the same inbox, marked with it. Here the chat goes through the REST API of this site, and with WordPlus Cloud it goes live.

= Does it work with WooCommerce? =

Yes. The inbox shows the customer, their orders and their cart beside the chat, invitation rules can watch the cart, and the assistant looks up orders and products. Other plugins add their own cards and tools through the same API.

= Which AI providers does the AI chatbot work with? =

OpenAI, Anthropic or Google Gemini, with a key of your own account, which the site keeps encrypted. Under More providers in Settings → AI assistants: OpenRouter, Mistral AI, Groq, DeepSeek, xAI, Azure OpenAI, Together AI, Fireworks AI, Cerebras and Hugging Face, a model server of your own such as Ollama, LM Studio, vLLM or LocalAI, or any other address that speaks the OpenAI API. Only models that call tools are offered there, as the assistant searches its knowledge with one. Other WordPlus plugins on the site, such as Better Messages, use the same keys. You pay the provider for what the assistant uses, and Evo Support counts it for you by the prices of the models, which WordPlus Cloud keeps up to date.

= Can I have more than one AI assistant? =

Yes. Set up OpenAI, Anthropic, Gemini or another service once, with as many accounts as you need, and give each assistant its own voice, languages, topics it never answers and a monthly spend limit. An assistant may also answer new emails and forms first, saying it is an AI, while the ticket stays open for your team.

= What are departments? =

Parts of your team, such as Sales and Support, each with its own members, office hours, assistant and knowledge bases. Visitors may choose one before they write, a page may name one, and the assistant or a member moves a chat to the department that answers it, saying so in the chat. Notifications, push and emails go to the team of the department. A site with one department looks as simple as before. Each public knowledge base with articles can have its own help center under /help/, an article may be in several, and each department answers from the ones it picks.

= Can each website and department have its own settings? =

Yes. Each department may keep its own office hours, or none, its own words outside them, whether a member online outside them answers, what visitors get while nobody answers, and its own answer times. Before a visitor chooses, the chat is open while any department offered is. Each website may set its own colour, button icon, corner, welcome line, colour scheme (Light or Dark, whatever the device of the visitor) and font. The fonts are fonts already on the devices of visitors: no font is loaded from Google Fonts or any other service. Saved replies may be kept to departments, and a chat shows those of its department first.

= Can the AI chatbot answer from my knowledge base? =

Yes, from the knowledge bases of its department. A base is public, for visitors too, or private, for the assistants and the team alone, and holds any mix of sources: articles, public or for the assistants alone, questions with answers, the posts, pages and products you choose, files (PDF, Word and text), the pages of another website and searches at other websites. Articles are optional: a site whose bases use none has no Articles menu and no help center. An assistant hands the chat to a person when the visitor asks or when it has no answer.

= Can the assistant read my documentation on another website? =

Yes, in Settings → Knowledge base → Add a source. Pages of a website takes the address of its llms.txt, its sitemap, a text file such as llms-full.txt or one page: only pages of that website are read, as its robots.txt allows, again daily. Search at a website asks a WordPress site, Algolia DocSearch, Meilisearch, Typesense or another JSON search live with each question, with nothing copied, and Visitors search it too lets the Help tab ask it as well. Each answer links the page it came from.

= Can I call visitors or see their screen? =

Yes, with the WordPlus Cloud plugin, as calls and screen sharing run on the servers of WordPlus Cloud. The visitor answers by voice or video, chooses what to share, and stops it at any time. Phone browsers cannot share a screen.

= Can my team guide a visitor on my site? =

Yes, with the WordPlus Cloud plugin, as the page goes to the team live through the servers of WordPlus Cloud. With the yes of the visitor, a team member sees the page they are on, live, and points the way, and with a second yes clicks and types for them. Password and card fields, payment forms and the parts of the pages you name in Settings are never shown, and paying stays with the visitor.

= Can the assistants use my other services? =

Yes, through MCP servers you add in Evo Support → Settings → MCP servers, such as a booking system or your shop, signed in with a key or OAuth. You choose which tools each assistant may use, which values the site fills itself, and who approves a tool that changes something: it waits as a request in the chat until a member approves or declines it. Every call is kept with its chat, with its values, its result and who approved it, and is exported and erased with the personal data of the visitor. Usage shows what the tools cost.

= Can Claude and ChatGPT work the inbox over MCP? =

Yes, on WordPress 6.9 and later. Claude and ChatGPT connect to the address in Evo Support → Settings → AI agents and sign in with OAuth: a member of your team allows them on a page of your site, choosing what each may do. Claude Code and Codex connect with a key from the same place, which gives the line to run for each. Each works as the member it was connected for, may do only what that member may do and was allowed, and shows in the same list, where Disconnect ends it at once. An agent allowed to Write drafts and not to Reply sends nothing: each reply it writes waits above the reply of the chat or ticket, for a member to read, change and send. Claude and ChatGPT reach your site from the internet, so the site must be public.

An agent reads and answers chats, leaves notes, assigns, closes and sorts tickets, and writes the articles of the knowledge base, several at a time, with their categories. It does the work of the inbox and nothing more: it cannot change the settings, the team, the forms, the departments or the knowledge bases, which stay with the administrators in Evo Support → Settings, and it never sees a key or a password.

= Can I block a visitor? =

Yes, from the chat or the details of the visitor, who is not told. A block holds their browser and their account, and if you choose their email and for 7 days their address. What they send is held for administrators for 30 days by default, then removed.

= What does it keep of visitors? =

Their chats and the details the team sees. IP addresses are kept for 30 days, or the days you choose under Locations in Settings → Visitors, which every WordPlus plugin on the site shares. They can be shown without their last part, or not kept at all, and the country and city stay. These come from Cloudflare when your site is behind it, from the DB-IP database you choose to keep on your site, or from the MaxMind database of WooCommerce, so no address is sent anywhere to look it up. Visitors browsing can be shown to the team only once they agreed in your cookie banner, through the WP Consent API, which most cookie banner plugins speak. Visits, with the pages seen, the page a visitor came in on and where they came from, and the searches of the help center are kept until you choose to delete them after a year, 90 or 30 days, in Settings → Visitors. Files can be deleted after 90 days or a year. The email a guest gives is kept once, encrypted, for every WordPlus plugin on the site. Emails to the team go out through the mail of your site, and to visitors through it or the mail service of the support address, never through WordPlus Cloud. A chat keeps its department and how it got there, and a ticket its number, priority and times, in no table of its own. A person who only ever emailed is a visitor by their address, and a link to Your requests is kept hashed for one hour. An email held as spam is kept for 30 days, then removed. A form keeps its answers as an entry with its request, and when the visitor agreed to its words. A sending held as spam is kept with its files for 30 days, then removed. Export and Erase Personal Data include entries.


= Is it translatable? =

Yes, every word, with WordPress translations, and the chat follows the language of your site and right to left. The words of each form are strings for WPML or Polylang to translate.

= What is removed when I delete the plugin? =

Its chats, visitors and their files, settings, the AI assistants, invitation rules, websites, departments, forms, the profiles of the team, the keys of your AI providers and of the AI agents, the questions with answers of the assistant, and the sources of the knowledge base, with what it read of other websites and the keys of its searches (your posts, pages and products stay). Support agents keep their accounts with the default role of the site. The articles of the knowledge base and their categories stay, with the knowledge bases that hold them, as the content of your site, and so does what every WordPlus plugin on the site shares: the location database and the captcha. Files moved to a storage of your own stay in it.

= Which mail servers does it fill in? =

When you choose one for a mailbox or SMTP in Evo Support → Settings → Email, its server is filled in, and reached with your own account, under its terms:

* Google: https://policies.google.com/terms and https://policies.google.com/privacy
* Zoho: https://www.zoho.com/terms.html and https://www.zoho.com/privacy.html
* Fastmail: https://www.fastmail.com/policies/terms-of-service/ and https://www.fastmail.com/policies/privacy/
* iCloud: https://www.apple.com/legal/internet-services/icloud/ and https://www.apple.com/legal/privacy/
* Yahoo: https://legal.yahoo.com/us/en/yahoo/terms/otos/index.html and https://legal.yahoo.com/us/en/yahoo/privacy/index.html
* Brevo: https://www.brevo.com/legal/termsofuse/ and https://www.brevo.com/legal/privacypolicy/
* SMTP2GO: https://www.smtp2go.com/terms/ and https://www.smtp2go.com/privacy/

= Where is the code of others, and its licences? =

Each minified script and stylesheet in assets has its readable version beside it, from the same sources. The code of others in the plugin, each with its version, licence and copyright, is in THIRD-PARTY-NOTICES.txt beside this readme: Preact (preact), @wordpress/i18n, Tannin (tannin, @tannin/compile, @tannin/evaluate, @tannin/plural-forms, @tannin/postfix), memize, sprintf-js, @wordplus/realtime-ui, react-merge-refs and qrcode-generator in the scripts, the line icons of Lucide, marks of Simple Icons, and in the WordPlus SDK (vendor/sdk) flag-icons, the MaxMind DB Reader for PHP, Cropper.js, fslightbox-react, @friendlycaptcha/sdk, LobeHub Icons and the PHP packages of its AI in vendor/sdk/ai/dependencies, Guzzle and ReactPHP among them.

== Screenshots ==

1. Live chat on a store page: the chat bubble in your colour, your team online and their answer
2. The helpdesk inbox in wp-admin, with the customer, their visit and their WooCommerce orders beside the chat
3. Support tickets from email, with a number, a priority and a time to answer by
4. The AI chatbot answers from your knowledge base and hands the chat to your team
5. The knowledge base your AI assistant answers from, and a test chat that names the source of its answer
6. The help center at /help/, in your own theme
7. Visitors on your site now, with every page of their visit and an invitation in one click
8. The form builder: fields, pages and conditions, each form sent opening a ticket
9. An AI agent writes a draft over MCP, and a person reads and sends it
10. On phones: the chat for visitors while your team is away, and the inbox for your team
11. Office hours for each department, shown to visitors in their own time zone
12. Get started walks you through your first day

== External services ==

Every request your site makes below carries the user agent of WordPress, which names your site.

= WordPlus Cloud =

Run by WordPlus (api.wordplus.cloud). Evo Support needs nothing of it to work, and asks it only this, each when an administrator chooses it:

* **Usage data, only if an administrator opts in** (off by default, Opt out on the Plugins screen), each part as chosen: their name and email, your site address, name, language and versions, the features in use (never text) and your plugins and themes, weekly and when the plugin is activated, deactivated or deleted, with any reason given.
* **Price list of the AI models.** Only when you click Check for new prices (Evo Support → Settings → AI assistants), the site asks cdn.wordplus.cloud or api.wordplus.cloud for newer prices of the AI models, with the version of the WordPlus SDK and the address of your site alone. Nothing is asked by itself, and the prices the plugin carries are used until then. They are kept as data, never run as code.
* **The plans of WordPlus Cloud.** Only when an administrator opens Evo Support → Upgrade, the site asks api.wordplus.cloud for its plans, their prices and what they add, in the language of the page, and sends nothing else. They are kept an hour, as data. A plan is bought on www.wordplus.cloud, which the page links to, and nothing comes back to the plugin from there.

The WordPlus Cloud plugin, from your WordPlus Cloud account, connects to ws.wordplus.cloud and rest.wordplus.cloud for live delivery, calls, guiding and push, as its own readme says.

* Terms of service: https://www.wordplus.cloud/terms
* Privacy policy: https://www.wordplus.cloud/privacy

= AI providers (a setting) =

Saving a key, opening an assistant once a day, or checking a service asks it for its models or sends one short test request. With an assistant on (Evo Support → Settings → AI assistants), each chat it answers goes to its provider: the messages, the first name the visitor gave, whether they are signed in, their browser language, the page they started on, the first names of the team online, your site name and address, its instructions, the passages of your content that answer it, and pictures the visitor sent, if it reads them. An order it looks up in WooCommerce goes too: its status, items, total, shipping, tracking and notes to the customer. A fast reply by AI on a support address or a form sends the email or the answers. Nothing is sent while the assistants are off, nor to a service no administrator set up.

* OpenAI (api.openai.com): https://openai.com/policies/terms-of-use and https://openai.com/policies/privacy-policy
* Anthropic (api.anthropic.com): https://www.anthropic.com/legal/commercial-terms and https://www.anthropic.com/legal/privacy
* Google Gemini (generativelanguage.googleapis.com): https://ai.google.dev/gemini-api/terms and https://policies.google.com/privacy
* OpenRouter (openrouter.ai): https://openrouter.ai/terms and https://openrouter.ai/privacy
* Mistral AI (api.mistral.ai): https://legal.mistral.ai/terms and https://legal.mistral.ai/terms/privacy-policy
* Groq (api.groq.com): https://groq.com/terms-of-use and https://groq.com/privacy-policy
* DeepSeek (api.deepseek.com): https://cdn.deepseek.com/policies/en-US/deepseek-open-platform-terms-of-service.html and https://cdn.deepseek.com/policies/en-US/deepseek-privacy-policy.html
* xAI (api.x.ai): https://x.ai/legal/terms-of-service-enterprise and https://x.ai/legal/privacy-policy
* Azure OpenAI (your resource at openai.azure.com): https://www.microsoft.com/licensing/terms/productoffering/MicrosoftAzure and https://learn.microsoft.com/en-us/azure/foundry/responsible-ai/openai/data-privacy
* Together AI (api.together.ai): https://www.together.ai/terms-of-service and https://www.together.ai/privacy
* Fireworks AI (api.fireworks.ai): https://fireworks.ai/terms-of-service and https://fireworks.ai/privacy-policy
* Cerebras (api.cerebras.ai): https://www.cerebras.ai/terms-of-service and https://www.cerebras.ai/privacy-policy
* Hugging Face (router.huggingface.co): https://huggingface.co/terms-of-service and https://huggingface.co/privacy

A model server of your own (Ollama, LM Studio, vLLM, LocalAI) or another address an administrator gives gets the same, and only there. An address on your own network is called only once an administrator says so, and is one your server reaches, never the computer of a visitor.

= MCP servers you add (a setting) =

Administrators may connect the assistants to MCP servers of their choice, such as a booking system. A tool call sends that server what the tool needs: the values the assistant chose from the chat, which may hold what a visitor wrote, and any value the site was set to fill, such as the email of a signed-in visitor. Signing in with OAuth gives it the name and address of your site. Nothing goes to a server no administrator added. Each is run by its own operator, under its own terms and privacy policy.

= AI agents =

Agents reach your site over MCP, which sends them nothing by itself. One signing in with OAuth may name itself by a web address, as Claude (claude.ai) and ChatGPT (chatgpt.com) do: your site reads it for the agent name and where to send the member back. What an agent reads goes to its provider.

* Claude and Claude Code: https://www.anthropic.com/legal/consumer-terms and https://www.anthropic.com/legal/privacy
* ChatGPT and Codex: https://openai.com/policies/terms-of-use and https://openai.com/policies/privacy-policy

= Websites in the knowledge base (a setting) =

Asked only once an administrator, or an AI agent with the knowledge scope, adds one under Evo Support → Settings → Knowledge base, and until it is removed. Each request is a GET over https and carries nothing of your chats, visitors or settings but this:

* **Pages of a website** (an llms.txt, a sitemap, a text file or a page): its robots.txt and the address, asked as an administrator types it, then by the scheduled task, never a page view, with the pages it names, again daily by conditional requests.
* **A search at a website** (a WordPress site, Algolia DocSearch, Meilisearch, Typesense or another JSON search): adding it follows its address once. Then it gets the words the assistant chose for a question, which may carry words of the visitor, the words a visitor types in the Help tab where Visitors search it too is on, those of a test search, and its key where it needs one. Never a name, an email address or the conversation.

Each website and search is under the terms and privacy policy of its operator, such as:

* Algolia: https://www.algolia.com/policies/terms/ and https://www.algolia.com/policies/privacy/
* Meilisearch Cloud: https://www.meilisearch.com/terms-of-use and https://www.meilisearch.com/privacy-policy
* Typesense Cloud: https://cloud.typesense.org/legal/terms and https://cloud.typesense.org/legal/privacy

= Gravatar =

The photos of the team and of signed-in visitors are their WordPress avatars, from Gravatar (gravatar.com) unless your site keeps its own or a member chose a photo in Evo Support → Your profile. Visitors load those of the team, and the team those of signed-in visitors. Each holds a hash of an email address, and Gravatar sees the IP address and browser of whoever loads it.

* Terms of service: https://wordpress.com/tos/
* Privacy policy: https://automattic.com/privacy/

= Cloud storage of your own (a setting) =

When an administrator chooses a storage of their own account (Cloudflare R2, Bunny.net, or Amazon S3 or one like it) in Evo Support → Settings → Files, the site sends each new file there with the keys entered, and browsers open the files from it. A test writes and reads a small file, and api.bunny.net is asked to clear a deleted file from its cache.

* Cloudflare R2: https://www.cloudflare.com/terms/ and https://www.cloudflare.com/privacypolicy/
* Bunny.net: https://bunny.net/tos/ and https://bunny.net/privacy/
* Amazon S3: https://aws.amazon.com/service-terms/ and https://aws.amazon.com/privacy/

= DB-IP (an administrator chooses it) =

Nothing is downloaded until an administrator chooses a database under Locations in Evo Support → Settings → Visitors. The site then downloads the free IP to Country Lite or IP to City Lite database from download.db-ip.com into uploads/wordplus/geo, and again monthly. DB-IP sees the address of your server and your site. Licensed under Creative Commons Attribution 4.0: https://creativecommons.org/licenses/by/4.0/ (IP Geolocation by DB-IP, https://db-ip.com).

* Terms of use: https://db-ip.com/db/lite.php

= The captcha of the site (a setting) =

Only on the pages of a form that asks one (Evo Support → Settings → Forms), and only for the provider an administrator chose under Captcha: its script, served by the site itself for Friendly Captcha, asks the provider to check that a person is sending, and the provider sees their browser and IP address. The site checks the answer with the provider, with that address for all but Friendly Captcha. ALTCHA, used until one is chosen, runs on the site alone.

* Cloudflare Turnstile: https://www.cloudflare.com/website-terms/ and https://www.cloudflare.com/privacypolicy/
* Google reCAPTCHA: https://policies.google.com/terms and https://policies.google.com/privacy
* hCaptcha: https://www.hcaptcha.com/terms and https://www.hcaptcha.com/privacy
* Friendly Captcha: https://friendlycaptcha.com/legal/terms/ and https://friendlycaptcha.com/legal/privacy-end-users/

= Your other websites =

Check that it works, in Evo Support → Settings → Websites, loads the home page of a website to find the code of the chat. Adding a website or changing its address reads its favicon once, kept in uploads.

= Your own mail and mail services (settings) =

Each support address sets in Evo Support → Settings → Email how its emails come in and its answers go out, on your own accounts, never through WordPlus Cloud. Emails come in over IMAP with TLS from your mail server, or are posted to your site by Mailgun, Postmark, SendGrid, Amazon SES (through SNS, or S3 for a large email), SparkPost or a Cloudflare Email Routing Worker. Answers go out by your site mail, an SMTP server, or the API of Amazon SES, Mailgun, Postmark or SendGrid, which receive the email and tell your site whether it arrived. For SNS the site fetches its signing certificate from amazonaws.com and confirms the subscription. With Opens on, an address sends its answers with a picture loaded from your site.

* Amazon SES, SNS and S3: https://aws.amazon.com/service-terms/ and https://aws.amazon.com/privacy/
* Mailgun: https://www.mailgun.com/legal/terms/ and https://www.mailgun.com/legal/privacy-policy/
* Postmark: https://postmarkapp.com/terms-of-service and https://postmarkapp.com/privacy-policy
* SendGrid: https://www.twilio.com/en-us/legal/tos and https://www.twilio.com/en-us/legal/privacy
* SparkPost (Bird): https://bird.com/legal/terms and https://bird.com/legal/privacy
* Cloudflare: https://www.cloudflare.com/website-terms/ and https://www.cloudflare.com/privacypolicy/

The mail servers Evo Support fills in for a mailbox or SMTP, reached with your own account, are listed in the FAQ.

== Changelog ==

= 1.0.0 =
* The first release.
* The chat bubble and the chat for visitors: files and pictures, a pre-chat form, light and dark, right to left, and full screen on phones.
* The inbox in wp-admin, on a computer and on a phone: assignments, search, the details of every visitor with their country and flag, and Visitors on the site.
* Invitations to chat, by a team member or by rules.
* Tickets and requests: a number, a priority, a time to answer by, snooze, one reminder and solved, with Your requests at /help/requests/ and in My account of WooCommerce.
* A form builder: pages, conditions, rules, templates, versions, entries and spam held, Other answers, translations by WPML or Polylang, forms as tabs of the chat, ready for keyboards and screen readers.
* Replies by email in the same chat, from your mailbox over IMAP or from your mail provider, with the bounces shown to the team.
* New emails to your support address as tickets, with spam held, We got your email, and answers from your support address.
* The AI assistant on your own key of OpenAI, Anthropic, Google Gemini or 10 more AI services, or on a model server of your own.
* Knowledge bases, public or private, from any mix of sources: articles if you want them, questions with answers, your content, files, the pages of other websites by llms.txt or sitemap, and searches at other websites asked live.
* Departments, each with its team, hours, assistant and knowledge bases, and a help center for each public base with articles.
* The chat on your other websites, in the same inbox.
* The help center on your site and the Help tab of the chat, which finds articles and pages.
* WooCommerce beside the chat and for the assistant, through an API any plugin can use.
* AI agents over MCP, on WordPress 6.9 and later, by key for Claude Code and Codex or by OAuth for Claude and ChatGPT, working the inbox and the articles of the knowledge base as the member they sign in as, and assistants calling the tools of the MCP servers you add, with approval by the team.
* Your profile for every member, notifications, emails to the team, and the Support agent role.
* Blocking a visitor.
* Evo Support → Upgrade, on what the WordPlus Cloud plugin adds: live delivery and typing, calls with visitors, screen sharing, guiding on the page and push to the team, which run on its servers.
* Since 1.0.0-beta.2: AI agents no longer change the settings, the team or the knowledge bases, which an administrator changes in wp-admin.
* Since 1.0.0-beta.2: the files an email brought that were not kept, as a zip when Files takes none, are named under the email with why, for the team and its agents.

= 1.0.0-beta.2 =
* Cc and Bcc on a reply by email. The Cc stays for the replies after it, as a mail app keeps it on a thread.
* Change or add the email of a customer beside the conversation, with a hint when its domain looks misspelled.
* Drafts counts only the drafts it lists.
* An email from Outlook keeps every word, where its dashes and the text after them were lost before.

= 1.0.0-beta.1 =
* The first beta.
