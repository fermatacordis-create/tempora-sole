=== Tempora SOLΞ ===
Contributors: opnvsole
Tags: scheduled content, opening hours, countdown, announcement bar, woocommerce discounts
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.25.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Your site changes by itself on its dates: notices, campaigns, seasonal effects, discounts, pages that open and close, and your opening hours.

== Description ==

When time activates the experience. Tell Tempora SOLΞ what should happen and when. It appears on its date and goes away by itself.

* **Notices, countdowns and pop-ups** between two dates, or around a day such as Christmas or Black Friday.
* **Campaigns**: several things with the same dates, in order. Confetti falls, then the offer pops up and, once closed, a bar stays.
* **Seasonal effects**: snow, lights, fireworks, leaves, petals and more. They respect the reduced motion setting, and lasting ones have a stop button.
* **Pages with dates**: a page opens and closes by itself. Outside its dates, visitors are told why or sent somewhere else.
* **Opening hours**: "Open until 8:00 pm" or "Closed. We open tomorrow at 9:30 am", with your week and a button to write to you by WhatsApp, email or your contact page.
* **Assistant**: ready-made templates for the whole year: sales, holidays, vacations, changes of season, the school year, local festivities and tourism, and whole campaigns: Christmas from December 1 to Three Kings' Day, Black Friday week with an offer of the day, Valentine's Day, the end of the school year, opening hours over Christmas and templates for restaurants and services. Nothing changes on your site until the last step.
* **Your community's calendar**: choose a religion in the assistant and it sets up its whole year. The Catholic one is the Roman liturgical calendar worked out day by day, with the saints of your country and diocese (Europe, Spain and the Diocese of Menorca so far), each solemnity on the day it is kept when two coincide, the liturgical seasons and the first Sunday of Advent. The Byzantine rite, for Orthodox and Eastern Catholics, with the new, the old (Julian) or the Gregorian calendar: the twelve great feasts, Pascha and its cycle, the fasts and the Church New Year. Also the great feasts of Judaism, Islam, Hinduism, Buddhism and Sikhism.
* **What is coming**: a box on the dashboard and on top of the schedule with what starts in the next two weeks, the texts you still have to write and the dates that arrive with nothing prepared.

* **In the visitor's language**: a notice or an effect can be only for visitors whose browser is in some languages, such as a greeting in Chinese, Korean or Vietnamese on Lunar New Year. The browser decides: Tempora does not look up where visitors are.

Nothing is switched on when you install it.

Tempora SOLΞ (also written Tempora SOLE) is developed by Notorius Vision and published by OPNV Systems. It is not related to any other company or product called Tempora.

= For WooCommerce shops =

* Scheduled discounts for the whole shop, some categories or some products. Your products are not edited: prices go back by themselves.
* Scheduled coupons.
* Limits: "for the first 50 purchases", or one per customer. The number left is the real one.
* Badges such as "New" on the product photo.
* Pre-orders: customers pay the full amount before the product comes out. They see the release day before paying, and it is written on their order. On that day, you get an email with the orders to deliver and, if you want, your customers get one too.
* Launch prices: "Launch price: €40. Then, €50", with nothing crossed out.

= Calendars =

27 calendars are included, and none is ticked for you: public holidays in Spain, Mexico, France, Germany, the United States, China and Japan; Christian, Orthodox, Jewish, Islamic, Hindu, Sikh and Buddhist holidays; commercial dates, seasons in both hemispheres, and Chinese, Korean, Maori, Maya, Mapuche, Quechua, Navajo and Inuit celebrations.

Some dates are announced or reviewed every year. Tempora SOLΞ tells you when a new version brings them.

= Privacy =

Tempora SOLΞ does not connect to any external service, does not load anything from other sites and does not track visitors. In the browser it only remembers, for that visit, which notices were closed. With purchase limits, it stores in each order which offer was used. If you add a WhatsApp button, the visitor only goes to WhatsApp when pressing it.

== Installation ==

1. Install and activate the plugin.
2. Open Tempora > Assistant and choose the dates you want to prepare.
3. Adjust the texts, colors and dates, and add them to your schedule.

To show your opening hours, use the Opening hours tab. To place them inside a page, write `[tempora_hours]` in it.

== Frequently Asked Questions ==

= Does it work with page caching? =

Notices, campaigns and opening hours are decided in the browser, so they end on time even if the page comes from a cache. Their start can be late if a cache kept the page for more than 48 hours. Discounts are always right in the cart and at checkout; a cached page may show the previous price until the cache is cleared. Tempora asks the best-known caching plugins to do it.

= Do I need WooCommerce? =

No. Only the shop features need it: scheduled discounts, coupons, purchase limits, badges, pre-orders and launch prices. Notices, effects, opening hours, pages with dates and "under construction" work without it.

= What happens if I deactivate it? =

Notices disappear and prices go back to normal, because your products were never changed. Pages with dates become visible to everyone again: switch them to draft first if you do not want that.

= Does it delete my data when I remove the plugin? =

Only if you ask for it in Tempora > Settings. Otherwise your schedule is kept in case you come back.

= Which time zone does it use? =

The one set in WordPress, unless you choose another one in Tempora > Settings. Opening hours always follow the time of your business, wherever the visitor is.

= In which languages is it available? =

English and Spanish. Each notice has a single text for the whole site.

== Screenshots ==

1. The year at a glance and the schedule.
2. A campaign: what happens, in order.
3. The assistant, with templates for every occasion.
4. Opening hours.
5. What visitors see: the offer.
6. What visitors see: the opening hours.

== Changelog ==

= 0.25.0 =
* The schedule warns about notices that coincide: when two appear on the same days, it says so, and whether they look like the same notice (visitors would see it twice) or come from different calendars, such as two religions.
* New setting, off by default: “One notice at a time”. When several notices fall on the same days, the site shows only one: the one with the highest priority, and if they are equal, one each visit.
* Each notice has a priority for when it coincides with others: first, normal or last.
* Two identical effects at the same time, such as the fireworks of two campaigns, play only once.

= 0.24.0 =
* Your own phrases on the “under construction” page: write them one per line, up to 30. One of yours comes right after the welcome, then one in every three; you can switch them off like the others.
* Other plugins can add their own blocks of phrases with the `tempora_works_phrases` filter.

= 0.23.2 =
* The comments on the “under construction” page come in one block per theme: the short ones and the last words go with their theme, so the label in the speech bubble no longer jumps from “Let us fix the SEO” to “Button and cookies: short ones”. What you had switched off stays off.

= 0.23.1 =
* The comments your site makes are now part of the page, so a translation plugin that works on the finished page translates them too.
* They wait until the visitor has answered the cookie notice or closed a window, and they no longer cover the button that stops the animation or the opening hours.
* Fixed: when a campaign got an internal code made only of digits, its lines did not show in the schedule and saving removed them.

= 0.23.0 =
* The comments your site makes now come out in a speech bubble with a little clock that shows the visitor's own time. Larger text, and it stays readable whatever the theme. Visitors who ask for less motion see it without animation.

= 0.22.1 =
* The notice bars of a campaign no longer push the page down while it loads: they are there from the start. A bar that waits for confetti, fireworks or a window still comes out after them.
* Fixed: switching off a campaign did nothing when its internal code happened to be all digits.

= 0.22.0 =
* Templates for the whole year, in three new groups. Throughout the year: new year plans, Blue Monday, spring in the garden, wardrobe change, getting ready for summer and for the cold, snow season, Earth, environment and animal days, and a big sports event. School year: the end of the school year (gifts for teachers, graduations, summer camps and courses, enrolment and revision) and the end of each term. Local festivities and tourism: World Book Day (Sant Jordi in Spain), Sant Joan, town festivities, a festival or fair nearby, and the start and end of the tourist season.
* More new templates: Carnival, Easter as a campaign, Grandparents' Day (Spain, Mexico and the United States), All Saints' sweets, first communions and the wedding season. In Spain, also the income tax return, getaways on public holidays and greetings for the celebrations of each region.
* New dates in the commercial calendar: Blue Monday, Carnival, Earth Day, World Book Day, World Environment Day, World Animal Day, Grandparents' Day and an approximate end of the school year, which follows the hemisphere.
* As always, discounts, coupons and badges come unticked, and the gaps for you to write do not appear on the site until you write them.

= 0.21.2 =
* The "Stop the animation" button and the "N left" notice can now be translated by translation plugins: their texts are also in the page as hidden text, not only inside a script.

= 0.21.1 =
* On phones, the "Stop the animation" button, corner notices and the floating opening hours no longer cover the site's own bars fixed at the bottom of the screen, such as a mobile menu: they move up above them. The button is also smaller on phones.
* The bar at the top also moves Moodle's fixed menu down, like other fixed headers.

= 0.21.0 =
* A notice, a pop-up or an effect can be only for visitors whose browser is in some languages. The browser decides on each visit: Tempora does not look up where the visitor is and keeps nothing.
* Two templates that greet in the visitor's language: Lunar New Year (Chinese, Korean and Vietnamese) and Mid-Autumn / Chuseok (Chinese and Korean).

= 0.20.1 =
* Addresses typed in forms only accept http, https or a path on your site.
* The FAQ lists every feature that needs WooCommerce.
* The plugin is now called Tempora SOLΞ, with the text domain “tempora-sole”.

= 0.20.0 =
* Whole campaigns, ready to use: Christmas from start to finish (days left until Christmas, a sign for Christmas Day saying you are closed, the end of the year and Three Kings' Day), Black Friday week (countdown the week before, an offer of the day from Monday to Thursday, the big day and Cyber Monday), Valentine's Day with a gift offer and a sign for the last minute, Halloween announced a week before and opening hours over Christmas.
* New templates for restaurants and bars: tables for the holidays, take-away menu, Valentine's dinner and a seasonal menu.
* The January and summer sales, back to school, Mother's and Father's Day are now whole campaigns: a notice before, the bar, a coupon and a badge if you want them, the last week and a thank-you the day after.
* New templates: Singles' Day (11/11), International Women's Day (nothing to sell), opening hours at Easter, appointments before the holidays and check-ups before summer and winter (a new group for services).
* Greet the public holidays of your country, one short greeting a day, without closing or selling. Days of mourning or remembrance are left out.
* Templates can leave a gap for you to write, such as “[Write Monday's offer…]”. Until you write it, that piece does not appear on the site.
* A piece can fall some days before or after its date: “the Monday before Black Friday”.
* “What is coming”: on the dashboard and on top of the schedule, what starts in the next two weeks, the texts still to write and the dates coming with nothing prepared.
* “Under construction” has its own tab. While the site is closed, a notice on top says so.
* The Tempora screen is centred on wide screens.
* When a calendar is missing, the schedule says which one and gives the name of the day (“Christmas”), not its code.

= 0.19.1 =
* The “under construction” page has a hook, “tempora_works_footer”, so another plugin can show its site assistant there and let it say the messages.

= 0.19.0 =
* “Under construction” can close only some pages, not the whole site.
* Five more scenes behind the sign: an office, a clockwork, a factory, a sculptor’s workshop and a chapel being painted. Visitors can switch scenes, or each visit can show a different one.
* Messages in a speech bubble: more than 700 short, funny lines in blocks that take turns. The ones tied to a moment (coming in, pressing F5, coming back, moving the mouse) only appear when it really happens. Each line can be switched off; the blocks that would not be true on most sites come switched off.
* A second headline to choose from: “Disaster in progress”.
* An assistant on the site can say the messages itself: it listens to the “tempora:say” event, and the bubble steps aside.
* The worker with the hammer now nails a board.

= 0.18.1 =
* The workers on the “under construction” page are redrawn: everyday eyes, a high-visibility vest and helmets of several colours.

= 0.18.0 =
* A new “under construction” page, full screen: a blurred building site at sunset with a crane, a digger, a dump truck and workers with their tools, a construction sign and the countdown. It follows the mouse and can be stopped.
* The whole site under construction can have an opening date: it shows the countdown and opens by itself.

= 0.17.0 =
* The whole site under construction with one click, without choosing a page or a date, and open again with another. Whoever works on the site keeps seeing it. Off by default.
* A “Settings” link in the list of plugins.

= 0.16.0 =
* Optional “page not found” in the voice of your site, with a clock that tells the right time, a search box and the way home. Off by default.
* Optional “under construction” page for pages that are not open yet: a blurred building site at sunset, with a crane, a dump truck and workers with their tools, a construction sign and the countdown.
* Pages that are not open yet can be seen as visitors see them, from the schedule.

= 0.15.1 =
* Fixed: “Delete everything from Tempora when the plugin is deleted” was not saved in 0.15.0.
* Fixed: custom events written in JSON came back garbled to the settings screen, which then refused to save them.

= 0.15.0 =
* Optional remarks from the site itself, after 20 seconds and for whoever stays a long while. Every remark has a “Do not disturb” button. Off by default.
* Optional touch of humour on product pages, off by default: a short remark for whoever has been looking at a price for a while. If it mentions the stock, the number is the real one and only when your shop already shows it.

= 0.14.0 =
* All ten effects redrawn: real snowflakes, leaves and petals, depth, wind, rockets, rain that splashes and confetti fired from the corners.
* Optional little surprise hidden in the countdowns, off by default. When one ends with the year, the twelve grapes too.

= 0.13.2 =
* Faster pages: effects are only downloaded once the page has finished loading, and never for visitors who asked for less motion or stopped the animation.
* The styles no longer delay the first view of the page.
* A bar that was already closed no longer makes the page jump.
* New logo in the dashboard.

= 0.13.1 =
* The bar at the top is no longer hidden behind fixed headers, such as the one in Divi.
* Labels and pre-order details appear next to the price on product pages made with Divi.

= 0.13.0 =
* Release day of a pre-order: an email and a notice with the orders to deliver.
* Optional email to the customers who pre-ordered, off by default.

= 0.12.0 =
* Pre-orders, paid in full, with the release day in the cart, at checkout and on the order.
* Launch prices that say what the product will cost later.
* New template: product launch.

= 0.11.0 =
* First version prepared for WordPress.org.
* English texts, with Spanish included.
* Option to delete all data when the plugin is removed.

== Upgrade Notice ==

= 0.25.0 =
The schedule warns when two notices coincide, and you can show only one at a time.

= 0.24.0 =
Write your own phrases for the “under construction” page.

= 0.23.1 =
The comments your site makes are translated with the page and wait for the cookie notice.

= 0.23.0 =
The comments your site makes now come out in a speech bubble with a little clock.

= 0.22.1 =
The notice bars of a campaign no longer push the page down while it loads.

= 0.22.0 =
Templates for the whole year: carnival, the end of the school year, local festivities, the tourist season and more.

= 0.21.2 =
On translated pages, the "Stop the animation" button shows in the visitor's language.

= 0.21.1 =
On phones, Tempora's button and notices no longer cover the site's bottom menu.

= 0.21.0 =
Greet visitors in their own language, decided by their browser.

= 0.20.1 =
Safer addresses in forms and the new name, Tempora SOLΞ.

= 0.20.0 =
Whole campaigns for Christmas, Black Friday week, Valentine's Day, the sales and more, holiday greetings, templates for restaurants and services, and “What is coming” on the dashboard.

= 0.19.1 =
The site assistant of another plugin can now say the “under construction” messages.

= 0.19.0 =
“Under construction” for some pages only, five more scenes and messages in a speech bubble.

= 0.18.1 =
The workers on the “under construction” page are redrawn.

= 0.18.0 =
A new full-screen “under construction” page, and an opening date for the whole site.

= 0.17.0 =
Put the whole site under construction with one click.

= 0.16.0 =
An optional “page not found” with a sense of humour.

= 0.15.1 =
Fixes two settings that were not saved properly.

= 0.15.0 =
Adds an optional touch of humour to product pages.

= 0.14.0 =
All the effects have been redrawn.

= 0.13.2 =
Effects no longer slow down the page.

= 0.13.1 =
Fixes the top bar and the product labels with Divi.

= 0.13.0 =
Tells you when pre-orders have to be delivered.

= 0.12.0 =
Adds pre-orders and launch prices.

= 0.11.0 =
First public version.
