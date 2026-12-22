<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/** @return array<string, string> */
function tempora_template_groups(): array
{
    return [
        'sales' => __('Sales', 'tempora'),
        'feasts' => __('Celebrations', 'tempora'),
        'seasons' => __('Change of season', 'tempora'),
        'closed' => __('Vacations and closed days', 'tempora'),
        'food' => __('Restaurants and bars', 'tempora'),
        'cultures' => __('Other cultures', 'tempora'),
    ];
}

/**
 * Plantillas del asistente. Ninguna se aplica sola: el administrador elige, retoca y confirma.
 *
 * - dates: las pone el administrador (valores de partida); sin ellas, las fechas salen de un calendario.
 * - packs: calendarios que hay que marcar para que funcione.
 * - for: tipos de web a los que se recomienda.
 * - off (en una pieza): viene desmarcada; los descuentos nunca se ofrecen ya puestos en plantillas de fiesta.
 * - loose: cada cosa va por su cuenta; las demás plantillas con varias cosas forman una campaña, en este orden.
 * - products: se eligen productos; true si hace falta alguno.
 * - repeat: se puede añadir más de una vez.
 * - name (en una pieza): cómo se llama en el asistente, si el tipo no basta («Oferta del lunes»).
 * - shift (en una pieza): cae unos días antes (negativo) o después de su fecha.
 * - Un texto con «[…]» es un hueco para el administrador: esa pieza no sale en la web hasta que lo escribe.
 *
 * @return array<string, array<string, mixed>>
 */
function tempora_templates(string $country, string $hemisphere, \DateTimeImmutable $now, bool $shop = false): array
{
    $kinds = $shop ? tempora_commerce_kinds() : [];
    $counts = $shop && tempora_counts_purchases();
    $south = $hemisphere === 'south';
    $civic = ['ES' => 'civic-es', 'MX' => 'civic-mx', 'FR' => 'civic-fr', 'DE' => 'civic-de', 'US' => 'civic-us', 'CN' => 'civic-cn', 'JP' => 'civic-jp'][$country] ?? '';
    $mother = ['ES' => 'mothers-day-es', 'MX' => 'mothers-day-mx', 'US' => 'mothers-day-second', 'DE' => 'mothers-day-second', 'CN' => 'mothers-day-second', 'JP' => 'mothers-day-second'][$country] ?? '';
    $father = ['ES' => 'fathers-day-es', 'MX' => 'fathers-day-june', 'FR' => 'fathers-day-june', 'US' => 'fathers-day-june', 'CN' => 'fathers-day-june', 'JP' => 'fathers-day-june'][$country] ?? '';

    $effect = static fn (string $what, string $when, string $mode = 'micro', int $before = 0, int $after = 0): array => compact('what', 'when', 'mode', 'before', 'after');
    $banner = static fn (string $when, string $text, int $before = 0, int $after = 0): array => ['what' => 'banner'] + compact('when', 'text', 'before', 'after');
    $popup = static fn (string $when, string $text, string $detail, int $before = 0): array => ['what' => 'popup'] + compact('when', 'text', 'detail', 'before');
    $count = static fn (string $when, string $text, int $before): array => ['what' => 'countdown', 'look' => 'card'] + compact('when', 'text', 'before');
    // Reyes: solo donde es fiesta grande.
    $kings = in_array($country, ['ES', 'MX'], true);

    // La página la escribe y la elige el administrador.
    $page = static fn (string $when, bool $off = true, int $before = 0): array => ['what' => 'page'] + compact('when', 'off', 'before');
    $discount = static fn (string $when, string $amount, bool $off = true): array => ['what' => 'discount'] + compact('when', 'amount', 'off');

    // Las fiestas de Navidad en curso o, si ya han pasado, las siguientes.
    $christmas = (int) $now->format('Y') - ($now->format('m-d') > '01-06' ? 0 : 1);

    $list = [
        // Ventas.
        'black-friday' => [
            'group' => 'sales', 'name' => __('Black Friday week', 'tempora'), 'for' => ['shop'], 'color' => '#111111', 'packs' => ['commercial'],
            'help' => __('The whole campaign: a countdown the week before, an offer of the day from Monday to Thursday, confetti and the big offer on Friday, the bar until Monday and Cyber Monday to close. You write the offers.', 'tempora'),
            'pieces' => [
                'count' => ['shift' => -4] + $count('black-friday', __('Black Week starts in', 'tempora'), 7),
                'mon' => ['shift' => -4, 'name' => __('Offer of the day: Monday', 'tempora')] + $popup('black-friday', __('Today\'s offer', 'tempora'), __('[Write Monday\'s offer…]', 'tempora')),
                'tue' => ['shift' => -3, 'name' => __('Offer of the day: Tuesday', 'tempora')] + $popup('black-friday', __('Today\'s offer', 'tempora'), __('[Write Tuesday\'s offer…]', 'tempora')),
                'wed' => ['shift' => -2, 'name' => __('Offer of the day: Wednesday', 'tempora')] + $popup('black-friday', __('Today\'s offer', 'tempora'), __('[Write Wednesday\'s offer…]', 'tempora')),
                'thu' => ['shift' => -1, 'name' => __('Offer of the day: Thursday', 'tempora')] + $popup('black-friday', __('Today\'s offer', 'tempora'), __('[Write Thursday\'s offer…]', 'tempora')),
                'party' => $effect('confetti', 'black-friday'),
                'window' => ['name' => __('The big day', 'tempora')] + $popup('black-friday', __('It is Black Friday', 'tempora'), __('[Write the big offer of the day…]', 'tempora')),
                'cyber' => ['name' => __('Cyber Monday', 'tempora')] + $popup('cyber-monday', __('Cyber Monday: the last day', 'tempora'), __('[Write the last offer…]', 'tempora')),
                'notice' => ['name' => __('Bar for the whole week', 'tempora')] + $banner('black-friday', __('Black Week: offers every day until Cyber Monday', 'tempora'), 4, 3),
                'price' => $discount('black-friday', '20'),
                'page' => $page('black-friday'),
            ],
        ],
        'cyber-monday' => [
            'group' => 'sales', 'name' => __('Cyber Monday', 'tempora'), 'for' => ['shop'], 'color' => '#1d3fbf', 'packs' => ['commercial'],
            'help' => __('A notice on the weekend before and on Monday itself.', 'tempora'),
            'pieces' => ['notice' => $banner('cyber-monday', __('Cyber Monday: last offers', 'tempora'), 2), 'price' => $discount('cyber-monday', '20')],
        ],
        'christmas-orders' => [
            'group' => 'sales', 'name' => __('Orders for Christmas', 'tempora'), 'for' => ['shop'], 'color' => '#8a1c2c', 'packs' => ['religious-christian'],
            'help' => __('A 15-day countdown to buy in time.', 'tempora'),
            'pieces' => ['count' => $count('christmas', __('Order before Christmas', 'tempora'), 15)],
        ],
        'winter-sales' => [
            'group' => 'sales', 'name' => __('January sale', 'tempora'), 'for' => ['shop'], 'color' => '#b3261e', 'packs' => ['commercial'],
            'help' => __('A notice from January 7 to February 28.', 'tempora'),
            'pieces' => ['notice' => $banner('winter-sales', __('January sale', 'tempora')), 'price' => $discount('winter-sales', '20')],
        ],
        'summer-sales' => [
            'group' => 'sales', 'name' => __('Summer sale', 'tempora'), 'for' => ['shop'], 'color' => '#b5460f', 'packs' => ['commercial'],
            'help' => __('A notice in July and August.', 'tempora'),
            'pieces' => ['notice' => $banner('summer-sales', __('Summer sale', 'tempora')), 'price' => $discount('summer-sales', '20')],
        ],
        'back-to-school' => [
            'group' => 'sales', 'name' => __('Back to school', 'tempora'), 'for' => ['shop'], 'color' => '#1f5f4a', 'packs' => ['commercial'],
            'help' => __('A notice from two weeks before September 1 until two weeks after.', 'tempora'),
            'pieces' => ['notice' => $banner('back-to-school', __('Everything ready for going back to school', 'tempora'), 14, 14)],
        ],
        'own-discount' => [
            'group' => 'sales', 'name' => __('Discount with dates', 'tempora'), 'for' => ['shop'], 'color' => '#b3261e', 'packs' => [], 'products' => false, 'dates' => ['', ''], 'repeat' => true,
            'help' => $counts
                ? __('Prices go down by themselves on the products you choose, or across the shop, and then go back. Also for the first purchases.', 'tempora')
                : __('Prices go down by themselves on the products you choose, or across the shop, and then go back.', 'tempora'),
            'pieces' => [
                'price' => $discount('', '10', false),
                'notice' => $banner('', __('{discount} off for a limited time', 'tempora')),
            ],
        ],
        'own-campaign' => [
            'group' => 'sales', 'name' => __('Offer for the first customers', 'tempora'), 'for' => ['shop'], 'color' => '#b3261e', 'packs' => [], 'products' => false, 'dates' => ['', ''], 'repeat' => true,
            'help' => __('Confetti falls, then the offer pops up and, once closed, a bar stays with how many are left. The price goes down by itself.', 'tempora'),
            'pieces' => [
                'party' => $effect('confetti', ''),
                'window' => $popup('', __('{discount} off', 'tempora'), __('For the first {orders} purchases. No codes: the price is already reduced.', 'tempora')),
                'notice' => $banner('', __('{discount} off: {left} left', 'tempora')),
                'price' => ['show' => '1', 'max' => '50'] + $discount('', '20', false),
            ],
        ],
        'own-new' => [
            'group' => 'sales', 'name' => __('New product', 'tempora'), 'for' => ['shop'], 'color' => '#7a3e9d', 'packs' => [], 'products' => true, 'dates' => ['', ''], 'repeat' => true,
            'help' => __('A “New” badge on the products you choose and a notice that leads to them. With a discount for the first purchases, if you want.', 'tempora'),
            'pieces' => [
                'tag' => ['what' => 'label', 'when' => '', 'tag' => __('New', 'tempora')],
                'notice' => $banner('', __('Our new arrival is here', 'tempora')),
                'price' => ['show' => '1'] + $discount('', '10'),
            ],
        ],
        'own-launch' => [
            'group' => 'sales', 'name' => __('Product launch', 'tempora'), 'for' => ['shop'], 'color' => '#1d3fbf', 'packs' => [], 'products' => true, 'dates' => ['', ''], 'repeat' => true,
            'help' => __('Customers order and pay before it comes out, with a launch price if you want. It comes out the day after the last one.', 'tempora'),
            'pieces' => [
                'notice' => $banner('', __('Order it now: it comes out on {back}', 'tempora')),
                'count' => ['off' => true] + $count('', __('It comes out in', 'tempora'), 0),
                'tag' => ['what' => 'label', 'when' => '', 'tag' => __('Pre-order', 'tempora')],
                'presale' => ['what' => 'presale', 'when' => ''],
                'price' => ['launch' => '1'] + $discount('', '20', false),
            ],
        ],
        'own-coupon' => [
            'group' => 'sales', 'name' => __('Coupon with dates', 'tempora'), 'for' => ['shop'], 'color' => '#1f5f4a', 'packs' => [], 'products' => false, 'dates' => ['', ''], 'repeat' => true,
            'help' => __('A code that only works between two dates, with a usage limit if you want, and the notice that announces it.', 'tempora'),
            'pieces' => [
                'coupon' => ['what' => 'coupon', 'when' => '', 'amount' => '10', 'code' => __('THANKS10', 'tempora'), 'nosale' => '1'],
                'notice' => $banner('', __('Use the code {code} and get {discount} off', 'tempora')),
            ],
        ],
        'own-page' => [
            'group' => 'sales', 'name' => __('Page with dates', 'tempora'), 'for' => ['shop', 'food', 'services', 'community'], 'color' => '#1d3fbf', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('A page that opens and closes by itself, and the notice that leads to it. For an offer, an event or a registration.', 'tempora'),
            'pieces' => [
                'page' => $page('', false),
                'notice' => $banner('', __('It is open now: come and see', 'tempora')),
            ],
        ],
        'own-offer' => [
            'group' => 'sales', 'name' => __('My own offer', 'tempora'), 'for' => ['shop', 'food'], 'color' => '#14213d', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('A notice between the two dates you choose.', 'tempora'),
            'pieces' => ['notice' => $banner('', __('Limited-time offer', 'tempora'))],
        ],

        // Fiestas.
        'christmas' => [
            'group' => 'feasts', 'name' => __('Christmas', 'tempora'), 'for' => ['shop', 'food', 'services', 'community'], 'color' => '#14532d', 'packs' => ['commercial', 'religious-christian'],
            'help' => __('Lights throughout the holidays, greetings that week and snow on Christmas Eve and Christmas Day.', 'tempora'),
            'pieces' => [
                'lights' => $effect('lights', 'christmas-campaign', 'persistent'),
                'notice' => $banner('christmas', __('Happy holidays!', 'tempora'), 4, 1),
                'snow' => $effect('snow', 'christmas', 'micro', 1),
            ],
        ],
        'christmas-season' => [
            'group' => 'feasts', 'name' => __('Christmas, from start to finish', 'tempora'), 'for' => ['shop', 'food', 'services', 'community'], 'color' => '#8a1c2c', 'packs' => ['commercial', 'religious-christian'],
            'help' => $kings
                ? __('From December 1 to January 6: how many days are left until Christmas, lights all along, snow, a sign for Christmas Day saying you are closed, another one for the end of the year and Three Kings\' Day to finish.', 'tempora')
                : __('From December 1 to January 6: how many days are left until Christmas, lights all along, snow, a sign for Christmas Day saying you are closed and another one for the end of the year.', 'tempora'),
            'pieces' => [
                'count' => $count('christmas', __('Days left until Christmas', 'tempora'), 24),
                'lights' => $effect('lights', 'christmas-campaign', 'persistent'),
                'snow' => $effect('snow', 'christmas', 'micro', 1),
                'xmas' => ['shut' => '1', 'name' => __('Christmas Day: closed', 'tempora')] + $popup('christmas', __('Merry Christmas!', 'tempora'), __('Today we are closed, spending it with our people. See you very soon.', 'tempora')),
                'nye' => ['name' => __('End of the year', 'tempora')] + $banner('new-years-eve', __('Thank you for this year. See you in the next one!', 'tempora')),
                'fireworks' => $effect('fireworks', 'new-years-eve', 'micro', 0, 1),
                'newyear' => ['shut' => '1', 'name' => __('New Year\'s Day: closed', 'tempora')] + $popup('new-year', __('Happy New Year!', 'tempora'), __('Today we are closed. Thank you for one more year with us.', 'tempora')),
                'kings' => ['off' => !$kings, 'name' => __('Three Kings\' Day', 'tempora')] + $banner('epiphany', __('Happy Three Kings\' Day!', 'tempora'), 1),
            ],
        ],
        'new-year' => [
            'group' => 'feasts', 'name' => __('New Year', 'tempora'), 'for' => ['food', 'community'], 'color' => '#14213d', 'packs' => ['commercial'],
            'help' => __('Fireworks and greetings on December 31 and January 1.', 'tempora'),
            'pieces' => [
                'notice' => $banner('new-years-eve', __('Happy New Year!', 'tempora'), 0, 1),
                'fireworks' => $effect('fireworks', 'new-years-eve', 'micro', 0, 1),
            ],
        ],
        'valentine' => [
            'group' => 'feasts', 'name' => __('Valentine\'s Day', 'tempora'), 'for' => ['shop', 'food'], 'color' => '#b3264a', 'packs' => ['commercial'],
            'help' => __('Notice in the week before, a gift offer in the last days, a sign for those who leave it until the last minute and hearts on February 14.', 'tempora'),
            'pieces' => [
                'hearts' => $effect('hearts', 'valentine'),
                'gift' => ['name' => __('Gift offer', 'tempora')] + $popup('valentine', __('A gift for your Valentine', 'tempora'), __('[Write your gift offer…]', 'tempora'), 3),
                'notice' => ['shift' => -2] + $banner('valentine', __('Something special for Valentine\'s Day', 'tempora'), 5),
                'late' => ['name' => __('For the last minute', 'tempora')] + $banner('valentine', __('A disaster and we know it. That is why today we are open until [your closing time…]', 'tempora'), 1),
            ],
        ],
        'mothers-day' => [
            'group' => 'feasts', 'name' => __('Mother\'s Day', 'tempora'), 'for' => ['shop', 'food'], 'color' => '#a23b72', 'packs' => ['commercial'],
            'help' => __('Notice in the week before and petals on the day.', 'tempora'),
            'pieces' => [
                'notice' => $banner($mother, __('Gifts for Mother\'s Day', 'tempora'), 7),
                'petals' => $effect('petals', $mother),
            ],
        ],
        'fathers-day' => [
            'group' => 'feasts', 'name' => __('Father\'s Day', 'tempora'), 'for' => ['shop'], 'color' => '#1f4e79', 'packs' => ['commercial'],
            'help' => __('A notice in the week before and on the day.', 'tempora'),
            'pieces' => ['notice' => $banner($father, __('Gifts for Father\'s Day', 'tempora'), 7)],
        ],
        'halloween' => [
            'group' => 'feasts', 'name' => __('Halloween', 'tempora'), 'for' => ['shop', 'food'], 'color' => '#b5460f', 'packs' => ['commercial'],
            'help' => __('A notice from a week before and dry leaves on October 31.', 'tempora'),
            'pieces' => [
                'notice' => $banner('halloween', __('Halloween is coming: we are getting ready', 'tempora'), 7),
                'leaves' => $effect('leaves', 'halloween'),
            ],
        ],
        'anniversary' => [
            'group' => 'feasts', 'name' => __('Your business anniversary', 'tempora'), 'for' => ['services', 'community'], 'color' => '#7a3e9d', 'packs' => [], 'dates' => ['', ''], 'yearly' => true,
            'help' => __('Notice and confetti on your date, every year.', 'tempora'),
            'pieces' => [
                'notice' => $banner('', __('It is our anniversary! Thank you for being with us', 'tempora')),
                'party' => $effect('confetti', ''),
            ],
        ],

        // Cierres.
        'holidays' => [
            'group' => 'closed', 'name' => __('Closed for vacation', 'tempora'), 'for' => ['shop', 'food', 'services', 'community'], 'color' => '#0f4c5c', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('Pop-up on arrival and bar at the top, with the day you are back.', 'tempora'),
            'pieces' => [
                'window' => $popup('', __('We are on vacation', 'tempora'), __('We are back on {back}.', 'tempora')),
                'notice' => $banner('', __('Closed for vacation. We are back on {back}.', 'tempora')),
            ],
        ],
        'closed-christmas' => [
            'group' => 'closed', 'name' => __('Closed at Christmas', 'tempora'), 'for' => ['services', 'community'], 'color' => '#14532d', 'packs' => [], 'yearly' => true,
            'dates' => [$christmas . '-12-24', ($christmas + 1) . '-01-06'],
            'help' => __('Pop-up with the day you are back. Change the dates to your own.', 'tempora'),
            'pieces' => ['window' => $popup('', __('We close at Christmas', 'tempora'), __('We are back on {back}. Happy holidays!', 'tempora'))],
        ],
        'closed-days' => [
            'group' => 'closed', 'name' => __('Closed for a few days', 'tempora'), 'for' => ['food', 'services'], 'color' => '#3f4b63', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('A notice for a long weekend, building work or something unexpected.', 'tempora'),
            'pieces' => ['notice' => $banner('', __('We are closed. We open on {back}.', 'tempora'))],
        ],
        'special-hours' => [
            'group' => 'closed', 'name' => __('Special hours', 'tempora'), 'for' => ['food', 'services'], 'color' => '#5b4100', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('A notice with the hours for those days.', 'tempora'),
            'pieces' => ['notice' => $banner('', __('Special hours these days: 9 am to 2 pm', 'tempora'))],
        ],
        'holiday-hours' => [
            'group' => 'closed', 'name' => __('Opening hours over Christmas', 'tempora'), 'for' => ['shop', 'food', 'services'], 'color' => '#14532d', 'packs' => ['commercial', 'religious-christian'], 'loose' => true,
            'help' => __('A notice before each holiday saying if you open and until what time. The days you are closed also count as closed in your opening hours.', 'tempora'),
            'pieces' => [
                'eve' => ['name' => __('December 24', 'tempora')] + $banner('christmas-eve', __('On December 24 we are open until [your closing time…]', 'tempora'), 2),
                'xmas' => ['shut' => '1', 'name' => __('December 25: closed', 'tempora')] + $banner('christmas', __('Closed on December 25. Merry Christmas!', 'tempora'), 1),
                'nye' => ['name' => __('December 31', 'tempora')] + $banner('new-years-eve', __('On December 31 we are open until [your closing time…]', 'tempora'), 2),
                'ny' => ['shut' => '1', 'name' => __('January 1: closed', 'tempora')] + $banner('new-year', __('Closed on January 1. Happy New Year!', 'tempora'), 1),
                'kings' => ['shut' => '1', 'off' => !$kings, 'name' => __('January 6: closed', 'tempora')] + $banner('epiphany', __('Closed on January 6. Happy Three Kings\' Day!', 'tempora'), 1),
            ],
        ],

        // Restaurantes y bares.
        'table-christmas' => [
            'group' => 'food', 'name' => __('Tables for the holidays', 'tempora'), 'for' => ['food'], 'color' => '#8a1c2c', 'packs' => ['commercial'],
            'help' => __('All of December, a notice to book for Christmas Eve, Christmas and New Year\'s Eve, and the booking page if you have one.', 'tempora'),
            'pieces' => [
                'notice' => $banner('new-years-eve', __('Book your table for Christmas Eve, Christmas and New Year\'s Eve', 'tempora'), 30),
                'page' => $page('new-years-eve', true, 30),
            ],
        ],
        'takeaway' => [
            'group' => 'food', 'name' => __('Take-away menu for the holidays', 'tempora'), 'for' => ['food'], 'color' => '#5b4100', 'packs' => ['commercial'],
            'help' => __('From December 1 to January 6, a notice about your take-away menu, with its page if you have one.', 'tempora'),
            'pieces' => [
                'notice' => $banner('christmas-campaign', __('Our take-away menu for the holidays is ready', 'tempora')),
                'page' => $page('christmas-campaign'),
            ],
        ],
        'valentine-dinner' => [
            'group' => 'food', 'name' => __('Valentine\'s dinner', 'tempora'), 'for' => ['food'], 'color' => '#b3264a', 'packs' => ['commercial'],
            'help' => __('Two weeks before, a notice to book the dinner; hearts on the night.', 'tempora'),
            'pieces' => [
                'notice' => $banner('valentine', __('Valentine\'s dinner: book your table', 'tempora'), 14),
                'hearts' => $effect('hearts', 'valentine'),
            ],
        ],

        // Otras culturas.
        'chinese-new-year' => [
            'group' => 'cultures', 'name' => __('Chinese New Year', 'tempora'), 'for' => [], 'color' => '#a3161b', 'packs' => ['culture-chinese'],
            'help' => __('Lanterns and greetings.', 'tempora'),
            'pieces' => [
                'lanterns' => $effect('lanterns', 'chinese-new-year', 'persistent', 0, 1),
                'notice' => $banner('chinese-new-year', __('Happy Chinese New Year!', 'tempora'), 0, 1),
            ],
        ],
        'diwali' => [
            'group' => 'cultures', 'name' => __('Diwali', 'tempora'), 'for' => [], 'color' => '#7b2d8b', 'packs' => ['religious-hinduism'],
            'help' => __('Lights and greetings.', 'tempora'),
            'pieces' => ['lights' => $effect('lights', 'diwali', 'persistent', 1, 1), 'notice' => $banner('diwali', __('Happy Diwali!', 'tempora'), 1)],
        ],
        'eid' => [
            'group' => 'cultures', 'name' => __('Eid al-Fitr', 'tempora'), 'for' => [], 'color' => '#14532d', 'packs' => ['religious-islam'],
            'help' => __('Greetings at the end of Ramadan.', 'tempora'),
            'pieces' => ['notice' => $banner('eid-al-fitr', __('Eid Mubarak', 'tempora'), 0, 2)],
        ],
        'hanukkah' => [
            'group' => 'cultures', 'name' => __('Hanukkah', 'tempora'), 'for' => [], 'color' => '#1d3fbf', 'packs' => ['religious-judaism'],
            'help' => __('Greetings during the eight days.', 'tempora'),
            'pieces' => ['notice' => $banner('hanukkah', __('Happy Hanukkah!', 'tempora'))],
        ],
    ];

    // Temporadas: empiezan con el solsticio o el equinoccio que toca en cada hemisferio.
    $seasons = [
        'spring' => [__('Spring', 'tempora'), __('Spring is here', 'tempora'), 'petals', $south ? 'equinox-september' : 'equinox-march', '#a23b72'],
        'summer' => [__('Summer', 'tempora'), __('Summer is here', 'tempora'), 'lensflare', $south ? 'solstice-december' : 'solstice-june', '#b5460f'],
        'autumn' => [__('Autumn', 'tempora'), __('Autumn is here', 'tempora'), 'leaves', $south ? 'equinox-march' : 'equinox-september', '#8a3b12'],
        'winter' => [__('Winter', 'tempora'), __('Winter is here', 'tempora'), 'snow', $south ? 'solstice-june' : 'solstice-december', '#1f4e79'],
    ];
    foreach ($seasons as $id => [$name, $text, $what, $when, $color]) {
        $list[$id] = [
            'group' => 'seasons', 'name' => $name, 'for' => ['shop'], 'color' => $color, 'packs' => ['seasonal-astronomical'],
            'help' => __('New season notice, and an effect during the first week.', 'tempora'),
            'pieces' => ['notice' => $banner($when, $text, 0, 6), 'effect' => $effect($what, $when, 'micro', 0, 6)],
        ];
    }

    // Cada plantilla de tienda, con lo que no puede faltarle.
    foreach (['own-discount' => 'discount', 'own-coupon' => 'coupon', 'own-new' => 'label', 'own-launch' => 'presale', 'own-campaign' => $counts ? 'discount' : ''] as $id => $needs) {
        if (!in_array($needs, $kinds, true)) {
            unset($list[$id]);
        }
    }
    foreach ($list as $id => $template) {
        $list[$id]['pieces'] = array_filter($template['pieces'], static fn (array $piece): bool => !in_array($piece['what'], \Tempora\Site\ActionConsumer::COMMERCE, true) || in_array($piece['what'], $kinds, true));
    }
    if (!tempora_has_pages()) {
        unset($list['own-page']);
        foreach ($list as $id => $template) {
            $list[$id]['pieces'] = array_filter($template['pieces'], static fn (array $piece): bool => $piece['what'] !== 'page');
        }
    }
    if ($mother === '') {
        unset($list['mothers-day']);
    }
    if ($father === '') {
        unset($list['fathers-day']);
    }

    // Un aviso por cada festivo del país, la víspera y el propio día.
    if ($civic !== '') {
        $info = tempora_packs()->describe($civic, get_locale(), $hemisphere);
        $pieces = [];
        foreach ($info['events'] as $eventId => $title) {
            /* translators: %s: holiday name */
            $pieces[$eventId] = $banner($eventId, sprintf(__('Closed for the holiday: %s', 'tempora'), $title), 1);
        }
        $list['public-holidays-' . strtolower($country)] = [
            'group' => 'closed', 'name' => $info['title'], 'for' => ['food', 'services'], 'color' => '#3f4b63', 'packs' => [$civic], 'pieces' => $pieces, 'loose' => true,
            'help' => __('A closing notice for each public holiday, from the day before. Remove the days you open.', 'tempora'),
        ];
    }

    return $list;
}
