<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/** @return array<string, string> */
function tempora_template_groups(): array
{
    return [
        'faith' => __('Your community\'s calendar', 'tempora-sole'),
        'sales' => __('Sales', 'tempora-sole'),
        'feasts' => __('Celebrations', 'tempora-sole'),
        'seasons' => __('Change of season', 'tempora-sole'),
        'year' => __('Throughout the year', 'tempora-sole'),
        'school' => __('School year', 'tempora-sole'),
        'local' => __('Local festivities and tourism', 'tempora-sole'),
        'closed' => __('Vacations and closed days', 'tempora-sole'),
        'food' => __('Restaurants and bars', 'tempora-sole'),
        'services' => __('Services and appointments', 'tempora-sole'),
        'cultures' => __('Other cultures', 'tempora-sole'),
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
function tempora_templates(string $country, string $hemisphere, \DateTimeImmutable $now, bool $shop = false, string $faith = '', string $region = 'general'): array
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
    // Viernes Santo es festivo en todo el país solo en algunos.
    $goodFriday = in_array($country, ['ES', 'DE'], true);
    // Las rebajas y las fiestas con regalo eligen productos solo en una tienda (vacío: toda la tienda).
    $pick = $shop ? ['products' => false] : [];
    $tag = static fn (string $when, string $text, int $before = 0): array => ['what' => 'label', 'off' => true, 'tag' => $text] + compact('when', 'before');
    $coupon = static fn (string $when, string $code, int $before = 0, int $after = 0): array => ['what' => 'coupon', 'off' => true, 'amount' => '10', 'code' => $code, 'nosale' => '1'] + compact('when', 'before', 'after');
    $summerStart = $south ? 'solstice-december' : 'solstice-june';
    $winterStart = $south ? 'solstice-june' : 'solstice-december';

    // La página la escribe y la elige el administrador.
    $page = static fn (string $when, bool $off = true, int $before = 0): array => ['what' => 'page'] + compact('when', 'off', 'before');
    $discount = static fn (string $when, string $amount, bool $off = true): array => ['what' => 'discount'] + compact('when', 'amount', 'off');

    // Las fiestas de Navidad en curso o, si ya han pasado, las siguientes.
    $christmas = (int) $now->format('Y') - ($now->format('m-d') > '01-06' ? 0 : 1);

    // Unas fechas de partida que el administrador cambia: las que están en curso o, si ya han pasado, las siguientes.
    $span = static function (string $from, string $to) use ($now): array {
        $year = (int) $now->format('Y');
        foreach ([$year - 1, $year, $year + 1] as $start) {
            $end = $start + ($to < $from ? 1 : 0);
            if ("$end-$to" >= $now->format('Y-m-d')) {
                return ["$start-$from", "$end-$to"];
            }
        }

        return ['', ''];
    };
    $springStart = $south ? 'equinox-september' : 'equinox-march';
    $autumnStart = $south ? 'equinox-march' : 'equinox-september';
    $spain = $country === 'ES';
    // El fin de curso cae en junio en el norte, en julio en México y en diciembre en el sur.
    $schoolEnd = $south ? 'school-year-end-south' : ($country === 'MX' ? 'school-year-end-mx' : 'school-year-end');
    $grand = ['ES' => 'grandparents-day-es', 'MX' => 'grandparents-day-mx', 'US' => 'grandparents-day-us'][$country] ?? '';

    $list = [
        // Ventas.
        'black-friday' => [
            'group' => 'sales', 'name' => __('Black Friday week', 'tempora-sole'), 'for' => ['shop'], 'color' => '#111111', 'packs' => ['commercial'],
            'help' => __('The whole campaign: a countdown the week before, an offer of the day from Monday to Thursday, confetti and the big offer on Friday, the bar until Monday and Cyber Monday to close. You write the offers.', 'tempora-sole'),
            'pieces' => [
                'count' => ['shift' => -4] + $count('black-friday', __('Black Week starts in', 'tempora-sole'), 7),
                'mon' => ['shift' => -4, 'name' => __('Offer of the day: Monday', 'tempora-sole')] + $popup('black-friday', __('Today\'s offer', 'tempora-sole'), __('[Write Monday\'s offer…]', 'tempora-sole')),
                'tue' => ['shift' => -3, 'name' => __('Offer of the day: Tuesday', 'tempora-sole')] + $popup('black-friday', __('Today\'s offer', 'tempora-sole'), __('[Write Tuesday\'s offer…]', 'tempora-sole')),
                'wed' => ['shift' => -2, 'name' => __('Offer of the day: Wednesday', 'tempora-sole')] + $popup('black-friday', __('Today\'s offer', 'tempora-sole'), __('[Write Wednesday\'s offer…]', 'tempora-sole')),
                'thu' => ['shift' => -1, 'name' => __('Offer of the day: Thursday', 'tempora-sole')] + $popup('black-friday', __('Today\'s offer', 'tempora-sole'), __('[Write Thursday\'s offer…]', 'tempora-sole')),
                'party' => $effect('confetti', 'black-friday'),
                'window' => ['name' => __('The big day', 'tempora-sole')] + $popup('black-friday', __('It is Black Friday', 'tempora-sole'), __('[Write the big offer of the day…]', 'tempora-sole')),
                'cyber' => ['name' => __('Cyber Monday', 'tempora-sole')] + $popup('cyber-monday', __('Cyber Monday: the last day', 'tempora-sole'), __('[Write the last offer…]', 'tempora-sole')),
                'notice' => ['name' => __('Bar for the whole week', 'tempora-sole')] + $banner('black-friday', __('Black Week: offers every day until Cyber Monday', 'tempora-sole'), 4, 3),
                'price' => $discount('black-friday', '20'),
                'page' => $page('black-friday'),
            ],
        ],
        'cyber-monday' => [
            'group' => 'sales', 'name' => __('Cyber Monday', 'tempora-sole'), 'for' => ['shop'], 'color' => '#1d3fbf', 'packs' => ['commercial'],
            'help' => __('A notice on the weekend before and on Monday itself.', 'tempora-sole'),
            'pieces' => ['notice' => $banner('cyber-monday', __('Cyber Monday: last offers', 'tempora-sole'), 2), 'price' => $discount('cyber-monday', '20')],
        ],
        'christmas-orders' => [
            'group' => 'sales', 'name' => __('Orders for Christmas', 'tempora-sole'), 'for' => ['shop'], 'color' => '#8a1c2c', 'packs' => ['religious-christian'],
            'help' => __('A 15-day countdown to buy in time.', 'tempora-sole'),
            'pieces' => ['count' => $count('christmas', __('Order before Christmas', 'tempora-sole'), 15)],
        ],
        'winter-sales' => [
            'group' => 'sales', 'name' => __('January sale', 'tempora-sole'), 'for' => ['shop'], 'color' => '#b3261e', 'packs' => ['commercial'], ...$pick,
            'help' => __('From January 7 to February 28: a notice two days before, the bar all along, the discount if you want one and a pop-up in the last week.', 'tempora-sole'),
            'pieces' => [
                'soon' => ['shift' => -2, 'after' => 1, 'name' => __('Two days before', 'tempora-sole')] + $banner('winter-sales', __('The January sale is about to start. [Tell what is included…]', 'tempora-sole')),
                'notice' => $banner('winter-sales', __('January sale', 'tempora-sole')),
                'price' => $discount('winter-sales', '20'),
                'tag' => $tag('winter-sales', __('Sale', 'tempora-sole')),
                'last' => ['shift' => 46, 'after' => 6, 'name' => __('Last week', 'tempora-sole')] + $popup('winter-sales', __('Last week of the January sale', 'tempora-sole'), __('[Explain exchanges, returns or what is left…]', 'tempora-sole')),
            ],
        ],
        'summer-sales' => [
            'group' => 'sales', 'name' => __('Summer sale', 'tempora-sole'), 'for' => ['shop'], 'color' => '#b5460f', 'packs' => ['commercial'], ...$pick,
            'help' => __('July and August: a notice two days before, a burst of sun on the first day, the bar all along, the discount if you want one and a notice in the last week.', 'tempora-sole'),
            'pieces' => [
                'soon' => ['shift' => -2, 'after' => 1, 'name' => __('Two days before', 'tempora-sole')] + $banner('summer-sales', __('The summer sale is about to start. [Tell what is included…]', 'tempora-sole')),
                'sun' => $effect('lensflare', 'summer-sales'),
                'notice' => $banner('summer-sales', __('Summer sale', 'tempora-sole')),
                'price' => $discount('summer-sales', '20'),
                'tag' => $tag('summer-sales', __('Sale', 'tempora-sole')),
                'last' => ['shift' => 55, 'after' => 6, 'name' => __('Last week', 'tempora-sole')] + $banner('summer-sales', __('Last days of the summer sale', 'tempora-sole')),
            ],
        ],
        'back-to-school' => [
            'group' => 'sales', 'name' => __('Back to school', 'tempora-sole'), 'for' => ['shop', 'services', 'community'], 'color' => '#1f5f4a', 'packs' => ['commercial'], ...$pick,
            'help' => __('From two weeks before September 1 until two weeks after: the bar, a pop-up with your timetables or places, and a badge, a coupon and a page if you want them.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('back-to-school', __('Everything ready for going back to school', 'tempora-sole'), 14, 14),
                'window' => $popup('back-to-school', __('Back to school', 'tempora-sole'), __('[Tell your timetables, places or deliveries…]', 'tempora-sole'), 5),
                'tag' => $tag('back-to-school', __('New school year', 'tempora-sole'), 3),
                'coupon' => $coupon('back-to-school', __('SCHOOL10', 'tempora-sole'), 0, 10),
                'page' => $page('back-to-school', true, 14),
            ],
        ],
        'singles-day' => [
            'group' => 'sales', 'name' => __('Singles\' Day (11/11)', 'tempora-sole'), 'for' => ['shop'], 'color' => '#c2185b', 'packs' => ['commercial'], ...$pick,
            'help' => __('A notice two days before, a countdown, confetti on November 11, and the discount or the coupon if you want them.', 'tempora-sole'),
            'pieces' => [
                'count' => $count('singles-day', __('Singles\' Day starts in', 'tempora-sole'), 2),
                'notice' => $banner('singles-day', __('11/11: [Write your offer…]', 'tempora-sole'), 2),
                'party' => $effect('confetti', 'singles-day'),
                'price' => $discount('singles-day', '11'),
                'coupon' => $coupon('singles-day', __('DAY1111', 'tempora-sole')),
            ],
        ],
        'own-discount' => [
            'group' => 'sales', 'name' => __('Discount with dates', 'tempora-sole'), 'for' => ['shop'], 'color' => '#b3261e', 'packs' => [], 'products' => false, 'dates' => ['', ''], 'repeat' => true,
            'help' => $counts
                ? __('Prices go down by themselves on the products you choose, or across the shop, and then go back. Also for the first purchases.', 'tempora-sole')
                : __('Prices go down by themselves on the products you choose, or across the shop, and then go back.', 'tempora-sole'),
            'pieces' => [
                'price' => $discount('', '10', false),
                'notice' => $banner('', __('{discount} off for a limited time', 'tempora-sole')),
            ],
        ],
        'own-campaign' => [
            'group' => 'sales', 'name' => __('Offer for the first customers', 'tempora-sole'), 'for' => ['shop'], 'color' => '#b3261e', 'packs' => [], 'products' => false, 'dates' => ['', ''], 'repeat' => true,
            'help' => __('Confetti falls, then the offer pops up and, once closed, a bar stays with how many are left. The price goes down by itself.', 'tempora-sole'),
            'pieces' => [
                'party' => $effect('confetti', ''),
                'window' => $popup('', __('{discount} off', 'tempora-sole'), __('For the first {orders} purchases. No codes: the price is already reduced.', 'tempora-sole')),
                'notice' => $banner('', __('{discount} off: {left} left', 'tempora-sole')),
                'price' => ['show' => '1', 'max' => '50'] + $discount('', '20', false),
            ],
        ],
        'own-new' => [
            'group' => 'sales', 'name' => __('New product', 'tempora-sole'), 'for' => ['shop'], 'color' => '#7a3e9d', 'packs' => [], 'products' => true, 'dates' => ['', ''], 'repeat' => true,
            'help' => __('A “New” badge on the products you choose and a notice that leads to them. With a discount for the first purchases, if you want.', 'tempora-sole'),
            'pieces' => [
                'tag' => ['what' => 'label', 'when' => '', 'tag' => __('New', 'tempora-sole')],
                'notice' => $banner('', __('Our new arrival is here', 'tempora-sole')),
                'price' => ['show' => '1'] + $discount('', '10'),
            ],
        ],
        'own-launch' => [
            'group' => 'sales', 'name' => __('Product launch', 'tempora-sole'), 'for' => ['shop'], 'color' => '#1d3fbf', 'packs' => [], 'products' => true, 'dates' => ['', ''], 'repeat' => true,
            'help' => __('Customers order and pay before it comes out, with a launch price if you want. It comes out the day after the last one.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('', __('Order it now: it comes out on {back}', 'tempora-sole')),
                'count' => ['off' => true] + $count('', __('It comes out in', 'tempora-sole'), 0),
                'tag' => ['what' => 'label', 'when' => '', 'tag' => __('Pre-order', 'tempora-sole')],
                'presale' => ['what' => 'presale', 'when' => ''],
                'price' => ['launch' => '1'] + $discount('', '20', false),
            ],
        ],
        'own-coupon' => [
            'group' => 'sales', 'name' => __('Coupon with dates', 'tempora-sole'), 'for' => ['shop'], 'color' => '#1f5f4a', 'packs' => [], 'products' => false, 'dates' => ['', ''], 'repeat' => true,
            'help' => __('A code that only works between two dates, with a usage limit if you want, and the notice that announces it.', 'tempora-sole'),
            'pieces' => [
                'coupon' => ['what' => 'coupon', 'when' => '', 'amount' => '10', 'code' => __('THANKS10', 'tempora-sole'), 'nosale' => '1'],
                'notice' => $banner('', __('Use the code {code} and get {discount} off', 'tempora-sole')),
            ],
        ],
        'own-page' => [
            'group' => 'sales', 'name' => __('Page with dates', 'tempora-sole'), 'for' => ['shop', 'food', 'services', 'community'], 'color' => '#1d3fbf', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('A page that opens and closes by itself, and the notice that leads to it. For an offer, an event or a registration.', 'tempora-sole'),
            'pieces' => [
                'page' => $page('', false),
                'notice' => $banner('', __('It is open now: come and see', 'tempora-sole')),
            ],
        ],
        'own-offer' => [
            'group' => 'sales', 'name' => __('My own offer', 'tempora-sole'), 'for' => ['shop', 'food'], 'color' => '#14213d', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('A notice between the two dates you choose.', 'tempora-sole'),
            'pieces' => ['notice' => $banner('', __('Limited-time offer', 'tempora-sole'))],
        ],

        // Fiestas.
        'christmas' => [
            'group' => 'feasts', 'name' => __('Christmas', 'tempora-sole'), 'for' => ['shop', 'food', 'services', 'community'], 'color' => '#14532d', 'packs' => ['commercial', 'religious-christian'],
            'help' => __('Lights throughout the holidays, greetings that week and snow on Christmas Eve and Christmas Day.', 'tempora-sole'),
            'pieces' => [
                'lights' => $effect('lights', 'christmas-campaign', 'persistent'),
                'notice' => $banner('christmas', __('Happy holidays!', 'tempora-sole'), 4, 1),
                'snow' => $effect('snow', 'christmas', 'micro', 1),
            ],
        ],
        'christmas-season' => [
            'group' => 'feasts', 'name' => __('Christmas, from start to finish', 'tempora-sole'), 'for' => ['shop', 'food', 'services', 'community'], 'color' => '#8a1c2c', 'packs' => ['commercial', 'religious-christian'],
            'help' => $kings
                ? __('From December 1 to January 6: how many days are left until Christmas, lights all along, snow, a sign for Christmas Day saying you are closed, another one for the end of the year and Three Kings\' Day to finish.', 'tempora-sole')
                : __('From December 1 to January 6: how many days are left until Christmas, lights all along, snow, a sign for Christmas Day saying you are closed and another one for the end of the year.', 'tempora-sole'),
            'pieces' => [
                'count' => $count('christmas', __('Days left until Christmas', 'tempora-sole'), 24),
                'lights' => $effect('lights', 'christmas-campaign', 'persistent'),
                'snow' => $effect('snow', 'christmas', 'micro', 1),
                'xmas' => ['shut' => '1', 'name' => __('Christmas Day: closed', 'tempora-sole')] + $popup('christmas', __('Merry Christmas!', 'tempora-sole'), __('Today we are closed, spending it with our people. See you very soon.', 'tempora-sole')),
                'nye' => ['name' => __('End of the year', 'tempora-sole')] + $banner('new-years-eve', __('Thank you for this year. See you in the next one!', 'tempora-sole')),
                'fireworks' => $effect('fireworks', 'new-years-eve', 'micro', 0, 1),
                'newyear' => ['shut' => '1', 'name' => __('New Year\'s Day: closed', 'tempora-sole')] + $popup('new-year', __('Happy New Year!', 'tempora-sole'), __('Today we are closed. Thank you for one more year with us.', 'tempora-sole')),
                'kings' => ['off' => !$kings, 'name' => __('Three Kings\' Day', 'tempora-sole')] + $banner('epiphany', __('Happy Three Kings\' Day!', 'tempora-sole'), 1),
            ],
        ],
        'new-year' => [
            'group' => 'feasts', 'name' => __('New Year', 'tempora-sole'), 'for' => ['food', 'community'], 'color' => '#14213d', 'packs' => ['commercial'],
            'help' => __('Fireworks and greetings on December 31 and January 1.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('new-years-eve', __('Happy New Year!', 'tempora-sole'), 0, 1),
                'fireworks' => $effect('fireworks', 'new-years-eve', 'micro', 0, 1),
            ],
        ],
        'valentine' => [
            'group' => 'feasts', 'name' => __('Valentine\'s Day', 'tempora-sole'), 'for' => ['shop', 'food'], 'color' => '#b3264a', 'packs' => ['commercial'],
            'help' => __('Notice in the week before, a gift offer in the last days, a sign for those who leave it until the last minute and hearts on February 14.', 'tempora-sole'),
            'pieces' => [
                'hearts' => $effect('hearts', 'valentine'),
                'gift' => ['name' => __('Gift offer', 'tempora-sole')] + $popup('valentine', __('A gift for your Valentine', 'tempora-sole'), __('[Write your gift offer…]', 'tempora-sole'), 3),
                'notice' => ['shift' => -2] + $banner('valentine', __('Something special for Valentine\'s Day', 'tempora-sole'), 5),
                'late' => ['name' => __('For the last minute', 'tempora-sole')] + $banner('valentine', __('A disaster and we know it. That is why today we are open until [your closing time…]', 'tempora-sole'), 1),
            ],
        ],
        'mothers-day' => [
            'group' => 'feasts', 'name' => __('Mother\'s Day', 'tempora-sole'), 'for' => ['shop', 'food'], 'color' => '#a23b72', 'packs' => ['commercial'],
            'help' => __('A notice the week before, a pop-up with your proposal in the last days, petals on the day and a thank-you the day after. Discount, coupon and badge if you want them.', 'tempora-sole'),
            ...$pick,
            'pieces' => [
                'petals' => $effect('petals', $mother),
                'window' => $popup($mother, __('Ideas for Mother\'s Day', 'tempora-sole'), __('[Explain how to order, book a table or make an appointment…]', 'tempora-sole'), 4),
                'notice' => $banner($mother, __('Mother\'s Day is coming. [Write your proposal…]', 'tempora-sole'), 7),
                'price' => ['before' => 4] + $discount($mother, '10'),
                'coupon' => $coupon($mother, __('MOM10', 'tempora-sole'), 4),
                'tag' => $tag($mother, __('To give as a gift', 'tempora-sole'), 10),
                'thanks' => ['shift' => 1, 'name' => __('The day after', 'tempora-sole')] + $banner($mother, __('Thank you for celebrating it with us.', 'tempora-sole')),
            ],
        ],
        'fathers-day' => [
            'group' => 'feasts', 'name' => __('Father\'s Day', 'tempora-sole'), 'for' => ['shop', 'food'], 'color' => '#1f4e79', 'packs' => ['commercial'], ...$pick,
            'help' => __('A notice the week before, a countdown in the last days and a thank-you the day after. Discount, coupon and badge if you want them.', 'tempora-sole'),
            'pieces' => [
                'count' => $count($father, __('Father\'s Day is in', 'tempora-sole'), 4),
                'notice' => $banner($father, __('Father\'s Day is coming. [Write your gift idea or menu…]', 'tempora-sole'), 7),
                'price' => ['before' => 4] + $discount($father, '10'),
                'coupon' => $coupon($father, __('DAD10', 'tempora-sole'), 4),
                'tag' => $tag($father, __('To give as a gift', 'tempora-sole'), 6),
                'thanks' => ['shift' => 1, 'name' => __('The day after', 'tempora-sole')] + $banner($father, __('Thank you for celebrating it with us.', 'tempora-sole')),
            ],
        ],
        'halloween' => [
            'group' => 'feasts', 'name' => __('Halloween', 'tempora-sole'), 'for' => ['shop', 'food'], 'color' => '#b5460f', 'packs' => ['commercial'],
            'help' => __('A notice from a week before and dry leaves on October 31.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('halloween', __('Halloween is coming: we are getting ready', 'tempora-sole'), 7),
                'leaves' => $effect('leaves', 'halloween'),
            ],
        ],
        'womens-day' => [
            'group' => 'feasts', 'name' => __('International Women\'s Day', 'tempora-sole'), 'for' => ['community', 'services', 'food', 'shop'], 'color' => '#6a1b9a', 'packs' => ['commercial'],
            'help' => __('A notice in the three days before March 8 with your activity or your message, and its page if you have one. Nothing to sell.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('womens-day', __('March 8: [Share your activity, timetable or message…]', 'tempora-sole'), 3),
                'page' => $page('womens-day', true, 7),
            ],
        ],
        'anniversary' => [
            'group' => 'feasts', 'name' => __('Your business anniversary', 'tempora-sole'), 'for' => ['services', 'community'], 'color' => '#7a3e9d', 'packs' => [], 'dates' => ['', ''], 'yearly' => true,
            'help' => __('Notice and confetti on your date, every year.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('', __('It is our anniversary! Thank you for being with us', 'tempora-sole')),
                'party' => $effect('confetti', ''),
            ],
        ],
        'carnival' => [
            'group' => 'feasts', 'name' => __('Carnival', 'tempora-sole'), 'for' => ['shop', 'food', 'community'], 'color' => '#6a1b9a', 'packs' => ['commercial'], ...$pick,
            'help' => __('From five days before Fat Thursday until Shrove Tuesday: a notice with your costumes, party or menu, and confetti during the carnival days. A badge if you want one.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('carnival', __('Carnival is here! [Tell your costumes, party or menu…]', 'tempora-sole'), 5),
                'party' => $effect('confetti', 'carnival'),
                'tag' => $tag('carnival', __('For carnival', 'tempora-sole'), 5),
            ],
        ],
        'easter-campaign' => [
            'group' => 'feasts', 'name' => __('Easter', 'tempora-sole'), 'for' => ['shop', 'food', 'services'], 'color' => '#5b4100', 'packs' => ['religious-christian'], ...$pick,
            'help' => __('From a week before Palm Sunday: a notice with your getaways, sweets or menu, and petals on Easter Sunday. A badge and a coupon if you want them. Your opening hours go in “Opening hours at Easter”.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('holy-week', __('Easter is coming. [Tell your getaways, sweets or menu…]', 'tempora-sole'), 7),
                'petals' => $effect('petals', 'easter'),
                'tag' => $tag('holy-week', __('For Easter', 'tempora-sole'), 7),
                'coupon' => $coupon('holy-week', __('EASTER10', 'tempora-sole'), 7),
            ],
        ],
        'grandparents-day' => [
            'group' => 'feasts', 'name' => __('Grandparents\' Day', 'tempora-sole'), 'for' => ['shop', 'food', 'community'], 'color' => '#7a3e9d', 'packs' => ['commercial'], ...$pick,
            'help' => __('A notice the week before with your proposal and greetings on the day. A badge and a coupon if you want them.', 'tempora-sole'),
            'pieces' => [
                'notice' => ['shift' => -1] + $banner($grand, __('Grandparents\' Day is coming. [Write your proposal…]', 'tempora-sole'), 6),
                'day' => ['name' => __('On the day', 'tempora-sole')] + $banner($grand, __('Happy Grandparents\' Day!', 'tempora-sole')),
                'tag' => $tag($grand, __('To give as a gift', 'tempora-sole'), 7),
                'coupon' => $coupon($grand, __('FAMILY10', 'tempora-sole'), 7),
            ],
        ],

        // A lo largo del año.
        'new-year-plans' => [
            'group' => 'year', 'name' => __('New year, new plans', 'tempora-sole'), 'for' => ['services', 'community', 'shop'], 'color' => '#1f5f4a', 'packs' => ['commercial'], ...$pick,
            'help' => __('From January 1 to 15, a notice for those who start something: a course, a sport, a habit. A coupon and a page if you want them.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('new-year', __('New year, new plans. [Tell what you offer to get started…]', 'tempora-sole'), 0, 14),
                'coupon' => $coupon('new-year', __('START10', 'tempora-sole'), 0, 14),
                'page' => ['after' => 14] + $page('new-year'),
            ],
        ],
        'blue-monday' => [
            'group' => 'year', 'name' => __('Blue Monday', 'tempora-sole'), 'for' => ['shop', 'food', 'services'], 'color' => '#1d3fbf', 'packs' => ['commercial'], ...$pick,
            'help' => __('On the third Monday of January, a notice with a touch of humour and, if you want, a coupon to cheer up the day.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('blue-monday', __('They say today is the saddest day of the year. An advertising campaign said so, not science. Just in case: [Write your plan to cheer it up…]', 'tempora-sole')),
                'coupon' => $coupon('blue-monday', __('SMILE10', 'tempora-sole')),
            ],
        ],
        'spring-garden' => [
            'group' => 'year', 'name' => __('Spring in the garden', 'tempora-sole'), 'for' => ['shop', 'services'], 'color' => '#2e7d32', 'packs' => ['seasonal-astronomical'], ...$pick,
            'help' => __('From a week before spring until a month after: a notice for plants, seeds and garden work, petals on the first day and a badge if you want one.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner($springStart, __('Spring is coming to the garden. [Tell what you have: plants, seeds, work…]', 'tempora-sole'), 7, 30),
                'petals' => $effect('petals', $springStart),
                'tag' => ['after' => 30] + $tag($springStart, __('For the garden', 'tempora-sole'), 7),
            ],
        ],
        'wardrobe' => [
            'group' => 'year', 'name' => __('Wardrobe change', 'tempora-sole'), 'for' => ['shop', 'services'], 'color' => '#7a3e9d', 'packs' => ['seasonal-astronomical'], 'loose' => true,
            'help' => __('A notice for a month when spring starts and another when autumn starts: new clothes, alterations, cleaning or storage. Untick the one you do not need.', 'tempora-sole'),
            'pieces' => [
                'spring' => ['name' => __('Spring', 'tempora-sole')] + $banner($springStart, __('Time to change the wardrobe. [Tell what is new for spring…]', 'tempora-sole'), 0, 30),
                'autumn' => ['name' => __('Autumn', 'tempora-sole')] + $banner($autumnStart, __('Time to change the wardrobe. [Tell what is new for autumn…]', 'tempora-sole'), 0, 30),
            ],
        ],
        'summer-ready' => [
            'group' => 'year', 'name' => __('Getting ready for summer', 'tempora-sole'), 'for' => ['shop', 'services'], 'color' => '#b5460f', 'packs' => ['seasonal-astronomical'],
            'help' => __('Six weeks before summer: a notice for sun care, sport, check-ups or whatever you prepare, and a coupon if you want one.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner($summerStart, __('Getting ready for summer? [Tell what you offer: sun care, sport, check-ups…]', 'tempora-sole'), 42),
                'coupon' => $coupon($summerStart, __('SUMMER10', 'tempora-sole'), 42),
            ],
        ],
        'cold-ready' => [
            'group' => 'year', 'name' => __('Getting ready for the cold', 'tempora-sole'), 'for' => ['shop', 'services'], 'color' => '#1f4e79', 'packs' => ['seasonal-astronomical'],
            'help' => __('From two months before winter: a notice for heating, insulation, warm clothes or saving energy at home, and a coupon if you want one.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner($winterStart, __('The cold is coming. [Tell how you help: heating, insulation, warm clothes, saving energy…]', 'tempora-sole'), 60),
                'coupon' => $coupon($winterStart, __('WARM10', 'tempora-sole'), 60),
            ],
        ],
        'snow-season' => [
            'group' => 'year', 'name' => __('Snow season', 'tempora-sole'), 'for' => ['shop', 'food', 'services', 'community'], 'color' => '#37474f', 'packs' => [], 'yearly' => true,
            'dates' => $south ? $span('06-15', '09-30') : $span('12-01', '03-31'),
            'help' => __('A notice for the whole season: conditions, rentals, opening hours. Change the dates to those of your area.', 'tempora-sole'),
            'pieces' => ['notice' => $banner('', __('The snow season is open. [Tell your conditions, rentals or opening hours…]', 'tempora-sole'))],
        ],
        'nature-days' => [
            'group' => 'year', 'name' => __('Earth, environment and animals', 'tempora-sole'), 'for' => ['community', 'services', 'shop', 'food'], 'color' => '#2e7d32', 'packs' => ['commercial'], 'loose' => true,
            'help' => __('A notice in the two days before Earth Day (April 22), World Environment Day (June 5) and World Animal Day (October 4), with your activity or your message. Untick the ones you do not want.', 'tempora-sole'),
            'pieces' => [
                'earth' => ['name' => __('Earth Day', 'tempora-sole')] + $banner('earth-day', __('Earth Day: [Share your activity or message…]', 'tempora-sole'), 2),
                'environment' => ['name' => __('World Environment Day', 'tempora-sole')] + $banner('environment-day', __('World Environment Day: [Share your activity or message…]', 'tempora-sole'), 2),
                'animals' => ['name' => __('World Animal Day', 'tempora-sole')] + $banner('animals-day', __('World Animal Day: [Share your activity, adoption day or message…]', 'tempora-sole'), 2),
            ],
        ],
        'big-match' => [
            'group' => 'year', 'name' => __('A big sports event', 'tempora-sole'), 'for' => ['food', 'shop', 'community'], 'color' => '#14532d', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('For a final, a championship or a race, with the dates you choose: a notice, a countdown and a coupon if you want them. The official names and logos of competitions are usually protected: describe it in your own words.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('', __('We are watching it here. [Tell where, when and what you offer…]', 'tempora-sole')),
                'count' => ['off' => true] + $count('', __('It starts in', 'tempora-sole'), 0),
                'coupon' => $coupon('', __('MATCH10', 'tempora-sole')),
            ],
        ],

        // Curso escolar.
        'school-year-end' => [
            'group' => 'school', 'name' => __('End of the school year', 'tempora-sole'), 'for' => ['shop', 'services', 'community', 'food'], 'color' => '#1f5f4a', 'packs' => ['commercial'], ...$pick,
            'help' => __('Around the end of classes: gifts for teachers, graduations, summer camps and courses, enrolment for next year and revision over the summer. Untick what you do not offer and move the date to your area\'s.', 'tempora-sole'),
            'pieces' => [
                'gifts' => ['off' => !$shop, 'name' => __('Gifts for teachers', 'tempora-sole')] + $banner($schoolEnd, __('Gifts to thank the teachers. [Tell what you have…]', 'tempora-sole'), 10),
                'party' => ['off' => true, 'name' => __('Graduations and end-of-year parties', 'tempora-sole')] + $banner($schoolEnd, __('Graduations and end-of-year parties: [Tell your menus, rooms or photos…]', 'tempora-sole'), 21),
                'summer' => ['after' => 14, 'name' => __('Summer camps and courses', 'tempora-sole')] + $popup($schoolEnd, __('Summer camps and courses', 'tempora-sole'), __('[Tell dates, ages, places and how to sign up…]', 'tempora-sole'), 21),
                'confetti' => $effect('confetti', $schoolEnd),
                'enrol' => ['name' => __('Enrolment for next year', 'tempora-sole')] + $banner($schoolEnd, __('Enrolment for next year is open. [Tell the deadline and the advantages of signing up early…]', 'tempora-sole'), 0, 30),
                'revision' => ['off' => true, 'name' => __('Revision over the summer', 'tempora-sole')] + $banner($schoolEnd, __('Revision classes over the summer. [Tell subjects, timetables and prices…]', 'tempora-sole'), 0, 45),
                'coupon' => $coupon($schoolEnd, __('ENROL10', 'tempora-sole'), 0, 30),
                'page' => $page($schoolEnd, true, 21),
            ],
        ],
        'term-ends' => [
            'group' => 'school', 'name' => __('End of each term', 'tempora-sole'), 'for' => ['services', 'community'], 'color' => '#3f4b63', 'packs' => ['religious-christian', 'commercial'], 'loose' => true,
            'help' => __('A notice the week before the Christmas break, the Easter break and the end of the year: marks, extra support and signing up for the next term. Move the dates to your area\'s.', 'tempora-sole'),
            'pieces' => [
                'christmas' => ['shift' => -3, 'name' => __('Before the Christmas break', 'tempora-sole')] + $banner('christmas', __('The term is ending. [Tell about extra support or signing up for the next term…]', 'tempora-sole'), 7),
                'easter' => ['name' => __('Before the Easter break', 'tempora-sole')] + $banner('palm-sunday', __('The term is ending. [Tell about extra support or signing up for the next term…]', 'tempora-sole'), 7),
                'year' => ['name' => __('End of the year', 'tempora-sole')] + $banner($schoolEnd, __('The school year is ending. [Tell about the summer or signing up for next year…]', 'tempora-sole'), 7),
            ],
        ],

        // Fiestas locales y turismo.
        'book-day' => [
            'group' => 'local', 'name' => $spain ? __('Sant Jordi and Book Day', 'tempora-sole') : __('World Book Day', 'tempora-sole'), 'for' => ['shop', 'food', 'community'], 'color' => '#b3261e', 'packs' => [$spain ? 'regional-es' : 'commercial'], ...$pick,
            'help' => $spain
                ? __('On April 23, roses and books: a notice from three days before, petals on the day, and a badge and a coupon if you want them.', 'tempora-sole')
                : __('On April 23: a notice from three days before, and a badge and a coupon if you want them.', 'tempora-sole'),
            'pieces' => [
                'notice' => $spain
                    ? $banner('es-sant-jordi', __('Sant Jordi: a rose and a book. [Write your proposal…]', 'tempora-sole'), 3)
                    : $banner('book-day', __('World Book Day: [Write your proposal…]', 'tempora-sole'), 3),
                'petals' => ['off' => !$spain] + $effect('petals', $spain ? 'es-sant-jordi' : 'book-day'),
                'tag' => $tag($spain ? 'es-sant-jordi' : 'book-day', __('For April 23', 'tempora-sole'), 3),
                'coupon' => $coupon($spain ? 'es-sant-jordi' : 'book-day', __('BOOK10', 'tempora-sole'), 3),
            ],
        ],
        'sant-joan' => [
            'group' => 'local', 'name' => __('Night of Sant Joan', 'tempora-sole'), 'for' => ['food', 'shop', 'community'], 'color' => '#b5460f', 'packs' => ['regional-es'],
            'help' => __('On June 23 and 24: a notice from five days before with your hours, menu or plan, and fireworks those two days.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('es-sant-joan', __('Sant Joan: [Tell your hours, menu or plan for the night…]', 'tempora-sole'), 5),
                'fireworks' => $effect('fireworks', 'es-sant-joan'),
            ],
        ],
        'town-festivities' => [
            'group' => 'local', 'name' => __('Town festivities', 'tempora-sole'), 'for' => ['food', 'shop', 'services', 'community'], 'color' => '#a23b72', 'packs' => [], 'dates' => ['', ''], 'repeat' => true, 'yearly' => true,
            'help' => __('For the festivities of your town or neighbourhood, with the dates you choose: a notice with your hours, menu or closed days, and confetti.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('', __('Our town is celebrating! [Tell your hours, menu or closed days…]', 'tempora-sole')),
                'party' => $effect('confetti', ''),
            ],
        ],
        'festival' => [
            'group' => 'local', 'name' => __('A festival or fair nearby', 'tempora-sole'), 'for' => ['food', 'shop', 'services', 'community'], 'color' => '#6a1b9a', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('For a festival, a fair or a concert near you, with the dates you choose: a notice and a countdown if you want one. The official names and logos are usually protected: describe it in your own words.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('', __('These are festival days. [Tell your hours, offer or plan for those days…]', 'tempora-sole')),
                'count' => ['off' => true] + $count('', __('It starts in', 'tempora-sole'), 0),
            ],
        ],
        'season-opening' => [
            'group' => 'local', 'name' => __('Start of the tourist season', 'tempora-sole'), 'for' => ['food', 'shop', 'services'], 'color' => '#0f4c5c', 'packs' => [], 'yearly' => true,
            'dates' => $south ? $span('11-01', '11-15') : $span('05-01', '05-15'),
            'help' => __('For the first two weeks of the season: a pop-up saying you are open again and a bar with your hours. Change the dates to yours.', 'tempora-sole'),
            'pieces' => [
                'window' => $popup('', __('We are open again', 'tempora-sole'), __('[Tell your hours and what is new this season…]', 'tempora-sole')),
                'notice' => $banner('', __('Season open. [Write your hours…]', 'tempora-sole')),
            ],
        ],
        'season-closing' => [
            'group' => 'local', 'name' => __('End of the tourist season', 'tempora-sole'), 'for' => ['food', 'shop', 'services'], 'color' => '#8a3b12', 'packs' => [], 'yearly' => true,
            'dates' => $south ? $span('04-01', '04-30') : $span('10-01', '10-31'),
            'help' => __('At the end of the season: a notice with the day you close and, if you want, an offer for the people who live here all year. Change the dates to yours.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('', __('End of the season: we close from {back}. [Tell your last opening hours…]', 'tempora-sole')),
                'locals' => ['off' => true, 'name' => __('Offer for residents', 'tempora-sole')] + $popup('', __('For those who are here all year', 'tempora-sole'), __('[Write your offer for residents…]', 'tempora-sole')),
                'coupon' => $coupon('', __('LOCAL10', 'tempora-sole')),
            ],
        ],

        // Cierres.
        'holidays' => [
            'group' => 'closed', 'name' => __('Closed for vacation', 'tempora-sole'), 'for' => ['shop', 'food', 'services', 'community'], 'color' => '#0f4c5c', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('Pop-up on arrival and bar at the top, with the day you are back.', 'tempora-sole'),
            'pieces' => [
                'window' => $popup('', __('We are on vacation', 'tempora-sole'), __('We are back on {back}.', 'tempora-sole')),
                'notice' => $banner('', __('Closed for vacation. We are back on {back}.', 'tempora-sole')),
            ],
        ],
        'closed-christmas' => [
            'group' => 'closed', 'name' => __('Closed at Christmas', 'tempora-sole'), 'for' => ['services', 'community'], 'color' => '#14532d', 'packs' => [], 'yearly' => true,
            'dates' => [$christmas . '-12-24', ($christmas + 1) . '-01-06'],
            'help' => __('Pop-up with the day you are back. Change the dates to your own.', 'tempora-sole'),
            'pieces' => ['window' => $popup('', __('We close at Christmas', 'tempora-sole'), __('We are back on {back}. Happy holidays!', 'tempora-sole'))],
        ],
        'closed-days' => [
            'group' => 'closed', 'name' => __('Closed for a few days', 'tempora-sole'), 'for' => ['food', 'services'], 'color' => '#3f4b63', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('A notice for a long weekend, building work or something unexpected.', 'tempora-sole'),
            'pieces' => ['notice' => $banner('', __('We are closed. We open on {back}.', 'tempora-sole'))],
        ],
        'special-hours' => [
            'group' => 'closed', 'name' => __('Special hours', 'tempora-sole'), 'for' => ['food', 'services'], 'color' => '#5b4100', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('A notice with the hours for those days.', 'tempora-sole'),
            'pieces' => ['notice' => $banner('', __('Special hours these days: 9 am to 2 pm', 'tempora-sole'))],
        ],
        'holiday-hours' => [
            'group' => 'closed', 'name' => __('Opening hours over Christmas', 'tempora-sole'), 'for' => ['shop', 'food', 'services'], 'color' => '#14532d', 'packs' => ['commercial', 'religious-christian'], 'loose' => true,
            'help' => __('A notice before each holiday saying if you open and until what time. The days you are closed also count as closed in your opening hours.', 'tempora-sole'),
            'pieces' => [
                'eve' => ['name' => __('December 24', 'tempora-sole')] + $banner('christmas-eve', __('On December 24 we are open until [your closing time…]', 'tempora-sole'), 2),
                'xmas' => ['shut' => '1', 'name' => __('December 25: closed', 'tempora-sole')] + $banner('christmas', __('Closed on December 25. Merry Christmas!', 'tempora-sole'), 1),
                'nye' => ['name' => __('December 31', 'tempora-sole')] + $banner('new-years-eve', __('On December 31 we are open until [your closing time…]', 'tempora-sole'), 2),
                'ny' => ['shut' => '1', 'name' => __('January 1: closed', 'tempora-sole')] + $banner('new-year', __('Closed on January 1. Happy New Year!', 'tempora-sole'), 1),
                'kings' => ['shut' => '1', 'off' => !$kings, 'name' => __('January 6: closed', 'tempora-sole')] + $banner('epiphany', __('Closed on January 6. Happy Three Kings\' Day!', 'tempora-sole'), 1),
            ],
        ],
        'easter-hours' => [
            'group' => 'closed', 'name' => __('Opening hours at Easter', 'tempora-sole'), 'for' => ['shop', 'food', 'services', 'community'], 'color' => '#5b4100', 'packs' => ['religious-christian'], 'loose' => true,
            'help' => $goodFriday
                ? __('Your Easter opening hours from three days before Palm Sunday, Good Friday closed and Easter greetings.', 'tempora-sole')
                : __('Your Easter opening hours from three days before Palm Sunday, and Easter greetings.', 'tempora-sole'),
            'pieces' => [
                'hours' => ['name' => __('Opening hours', 'tempora-sole')] + $banner('holy-week', __('Easter opening hours: [Write when you open and close…]', 'tempora-sole'), 3),
                'friday' => ['shut' => '1', 'off' => !$goodFriday, 'name' => __('Good Friday: closed', 'tempora-sole')] + $banner('good-friday', __('Closed on Good Friday.', 'tempora-sole'), 1),
                'easter' => ['name' => __('Easter Sunday', 'tempora-sole')] + $banner('easter', __('Happy Easter!', 'tempora-sole')),
            ],
        ],

        // Restaurantes y bares.
        'table-christmas' => [
            'group' => 'food', 'name' => __('Tables for the holidays', 'tempora-sole'), 'for' => ['food'], 'color' => '#8a1c2c', 'packs' => ['commercial'],
            'help' => __('All of December, a notice to book for Christmas Eve, Christmas and New Year\'s Eve, and the booking page if you have one.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('new-years-eve', __('Book your table for Christmas Eve, Christmas and New Year\'s Eve', 'tempora-sole'), 30),
                'page' => $page('new-years-eve', true, 30),
            ],
        ],
        'takeaway' => [
            'group' => 'food', 'name' => __('Take-away menu for the holidays', 'tempora-sole'), 'for' => ['food'], 'color' => '#5b4100', 'packs' => ['commercial'],
            'help' => __('From December 1 to January 6, a notice about your take-away menu, with its page if you have one.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('christmas-campaign', __('Our take-away menu for the holidays is ready', 'tempora-sole')),
                'page' => $page('christmas-campaign'),
            ],
        ],
        'seasonal-menu' => [
            'group' => 'food', 'name' => __('Seasonal menu', 'tempora-sole'), 'for' => ['food'], 'color' => '#2e7d32', 'packs' => ['seasonal-astronomical'], 'loose' => true,
            'help' => __('When each season starts, a notice for a week about your new menu. Untick the seasons when you do not change it.', 'tempora-sole'),
            'pieces' => [
                'spring' => ['name' => __('Spring', 'tempora-sole')] + $banner($south ? 'equinox-september' : 'equinox-march', __('Our spring menu is here. [Write what is new…]', 'tempora-sole'), 0, 6),
                'summer' => ['name' => __('Summer', 'tempora-sole')] + $banner($summerStart, __('Our summer menu is here. [Write what is new…]', 'tempora-sole'), 0, 6),
                'autumn' => ['name' => __('Autumn', 'tempora-sole')] + $banner($south ? 'equinox-march' : 'equinox-september', __('Our autumn menu is here. [Write what is new…]', 'tempora-sole'), 0, 6),
                'winter' => ['name' => __('Winter', 'tempora-sole')] + $banner($winterStart, __('Our winter menu is here. [Write what is new…]', 'tempora-sole'), 0, 6),
            ],
        ],
        'valentine-dinner' => [
            'group' => 'food', 'name' => __('Valentine\'s dinner', 'tempora-sole'), 'for' => ['food'], 'color' => '#b3264a', 'packs' => ['commercial'],
            'help' => __('Two weeks before, a notice to book the dinner; hearts on the night.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('valentine', __('Valentine\'s dinner: book your table', 'tempora-sole'), 14),
                'hearts' => $effect('hearts', 'valentine'),
            ],
        ],
        'all-saints-sweets' => [
            'group' => 'food', 'name' => __('All Saints\' sweets', 'tempora-sole'), 'for' => ['food', 'shop'], 'color' => '#8a3b12', 'packs' => ['religious-christian'],
            'help' => __('From ten days before November 1: a notice for chestnuts and the sweets of the season.', 'tempora-sole'),
            'pieces' => ['notice' => $banner('all-saints', __('Chestnuts and All Saints\' sweets are here. [Tell what you have…]', 'tempora-sole'), 10)],
        ],

        // Servicios y citas.
        'appointments-christmas' => [
            'group' => 'services', 'name' => __('Appointments before the holidays', 'tempora-sole'), 'for' => ['services'], 'color' => '#1f4e79', 'packs' => ['religious-christian'],
            'help' => __('From November 20 to December 20, a notice to book before the holidays; in the last week, a pop-up with the deadlines. With your booking page if you have one.', 'tempora-sole'),
            'pieces' => [
                'notice' => ['shift' => -5] + $banner('christmas', __('Book your appointment before the holidays. [Tell how and until when…]', 'tempora-sole'), 30),
                'window' => ['shift' => -5, 'name' => __('Last week', 'tempora-sole')] + $popup('christmas', __('Last appointments before the holidays', 'tempora-sole'), __('[Explain deadlines, cancellations and opening hours…]', 'tempora-sole'), 7),
                'page' => ['shift' => -5] + $page('christmas', true, 30),
            ],
        ],
        'check-ups' => [
            'group' => 'services', 'name' => __('Check-ups before summer and winter', 'tempora-sole'), 'for' => ['services'], 'color' => '#37474f', 'packs' => ['seasonal-astronomical'], 'loose' => true,
            'help' => __('Two weeks before summer and before winter, a notice to book a check-up. With a coupon if you want one.', 'tempora-sole'),
            'pieces' => [
                'summer' => ['name' => __('Before summer', 'tempora-sole')] + $banner($summerStart, __('Get ready for summer: book your check-up. [Tell what you check…]', 'tempora-sole'), 14),
                'winter' => ['name' => __('Before winter', 'tempora-sole')] + $banner($winterStart, __('Get ready for winter: book your check-up. [Tell what you check…]', 'tempora-sole'), 14),
                'coupon' => $coupon($summerStart, __('CHECK10', 'tempora-sole'), 14),
            ],
        ],
        'communions' => [
            'group' => 'services', 'name' => __('First communions', 'tempora-sole'), 'for' => ['food', 'shop', 'services'], 'color' => '#5b4100', 'packs' => [], 'yearly' => true,
            'dates' => $south ? $span('10-15', '12-15') : $span('04-15', '06-15'),
            'help' => __('In communion season: a notice to book menus, outfits, photos or gifts in time, and its page if you have one. Change the dates to those of your area.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('', __('Communions: book in time. [Tell what you offer: menus, outfits, photos, gifts…]', 'tempora-sole')),
                'page' => $page(''),
            ],
        ],
        'weddings' => [
            'group' => 'services', 'name' => __('Wedding season', 'tempora-sole'), 'for' => ['food', 'shop', 'services'], 'color' => '#a23b72', 'packs' => [], 'yearly' => true,
            'dates' => $south ? $span('10-01', '03-31') : $span('04-01', '09-30'),
            'help' => __('In the months with the most weddings: a notice for couples and guests, and its page if you have one. Change the dates to yours.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('', __('Getting married this year? [Tell what you offer and how to book…]', 'tempora-sole')),
                'page' => $page(''),
            ],
        ],
        'tax-return-es' => [
            'group' => 'services', 'name' => __('Income tax return', 'tempora-sole'), 'for' => ['services'], 'color' => '#1f4e79', 'packs' => [], 'dates' => ['', ''],
            'help' => __('For advisers: a notice for the whole income tax campaign and a pop-up with what to bring. The tax agency sets the dates every year: write them in.', 'tempora-sole'),
            'pieces' => [
                'notice' => $banner('', __('The income tax campaign is open. [Tell how to book an appointment…]', 'tempora-sole')),
                'window' => ['off' => true] + $popup('', __('Your income tax return', 'tempora-sole'), __('[Explain deadlines, prices and the documents to bring…]', 'tempora-sole')),
            ],
        ],

        // Otras culturas.
        // Saludar en su idioma: solo lo ve quien tiene el navegador en esa lengua. Los textos van ya escritos en ella.
        'lunar-new-year-greetings' => [
            'group' => 'cultures', 'name' => __('Lunar New Year in the visitor\'s language', 'tempora-sole'), 'for' => [], 'color' => '#a3161b', 'packs' => ['culture-chinese', 'culture-korean'], 'loose' => true,
            'help' => __('On Lunar New Year, a greeting in Chinese, Korean or Vietnamese, only for visitors whose browser is in that language. Everyone else sees nothing.', 'tempora-sole'),
            'pieces' => [
                'zh' => ['name' => '中文', 'langs' => ['zh']] + $banner('chinese-new-year', '新年快乐！', 0, 1),
                'ko' => ['name' => '한국어', 'langs' => ['ko']] + $banner('seollal', '새해 복 많이 받으세요!', 0, 1),
                'vi' => ['name' => 'Tiếng Việt', 'langs' => ['vi']] + $banner('chinese-new-year', 'Chúc mừng năm mới!', 0, 1),
            ],
        ],
        'mid-autumn-greetings' => [
            'group' => 'cultures', 'name' => __('Mid-Autumn and Chuseok in the visitor\'s language', 'tempora-sole'), 'for' => [], 'color' => '#b5651d', 'packs' => ['culture-chinese', 'culture-korean'], 'loose' => true,
            'help' => __('A greeting in Chinese on the Mid-Autumn Festival and in Korean on Chuseok, only for visitors whose browser is in that language.', 'tempora-sole'),
            'pieces' => [
                'zh' => ['name' => '中文', 'langs' => ['zh']] + $banner('mid-autumn', '中秋节快乐！'),
                'ko' => ['name' => '한국어', 'langs' => ['ko']] + $banner('chuseok', '즐거운 추석 보내세요!'),
            ],
        ],
        'chinese-new-year' => [
            'group' => 'cultures', 'name' => __('Chinese New Year', 'tempora-sole'), 'for' => [], 'color' => '#a3161b', 'packs' => ['culture-chinese'],
            'help' => __('Lanterns and greetings.', 'tempora-sole'),
            'pieces' => [
                'lanterns' => $effect('lanterns', 'chinese-new-year', 'persistent', 0, 1),
                'notice' => $banner('chinese-new-year', __('Happy Chinese New Year!', 'tempora-sole'), 0, 1),
            ],
        ],
        'diwali' => [
            'group' => 'cultures', 'name' => __('Diwali', 'tempora-sole'), 'for' => [], 'color' => '#7b2d8b', 'packs' => ['religious-hinduism'],
            'help' => __('Lights and greetings.', 'tempora-sole'),
            'pieces' => ['lights' => $effect('lights', 'diwali', 'persistent', 1, 1), 'notice' => $banner('diwali', __('Happy Diwali!', 'tempora-sole'), 1)],
        ],
        'eid' => [
            'group' => 'cultures', 'name' => __('Eid al-Fitr', 'tempora-sole'), 'for' => [], 'color' => '#14532d', 'packs' => ['religious-islam'],
            'help' => __('Greetings at the end of Ramadan.', 'tempora-sole'),
            'pieces' => ['notice' => $banner('eid-al-fitr', __('Eid Mubarak', 'tempora-sole'), 0, 2)],
        ],
        'hanukkah' => [
            'group' => 'cultures', 'name' => __('Hanukkah', 'tempora-sole'), 'for' => [], 'color' => '#1d3fbf', 'packs' => ['religious-judaism'],
            'help' => __('Greetings during the eight days.', 'tempora-sole'),
            'pieces' => ['notice' => $banner('hanukkah', __('Happy Hanukkah!', 'tempora-sole'))],
        ],
    ];

    // Temporadas: empiezan con el solsticio o el equinoccio que toca en cada hemisferio.
    $seasons = [
        'spring' => [__('Spring', 'tempora-sole'), __('Spring is here', 'tempora-sole'), 'petals', $south ? 'equinox-september' : 'equinox-march', '#a23b72'],
        'summer' => [__('Summer', 'tempora-sole'), __('Summer is here', 'tempora-sole'), 'lensflare', $south ? 'solstice-december' : 'solstice-june', '#b5460f'],
        'autumn' => [__('Autumn', 'tempora-sole'), __('Autumn is here', 'tempora-sole'), 'leaves', $south ? 'equinox-march' : 'equinox-september', '#8a3b12'],
        'winter' => [__('Winter', 'tempora-sole'), __('Winter is here', 'tempora-sole'), 'snow', $south ? 'solstice-june' : 'solstice-december', '#1f4e79'],
    ];
    foreach ($seasons as $id => [$name, $text, $what, $when, $color]) {
        $list[$id] = [
            'group' => 'seasons', 'name' => $name, 'for' => ['shop'], 'color' => $color, 'packs' => ['seasonal-astronomical'],
            'help' => __('New season notice, and an effect during the first week.', 'tempora-sole'),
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
    if ($grand === '') {
        unset($list['grandparents-day']);
    }
    // Los trimestres siguen el calendario del norte: Navidad y Semana Santa.
    if ($south) {
        unset($list['term-ends']);
    }
    if (!$spain) {
        unset($list['sant-joan'], $list['tax-return-es']);
    } else {
        // Fiestas de las comunidades: cada uno marca las de su zona.
        $info = tempora_packs()->describe('regional-es', get_locale(), $hemisphere);
        $greet = [];
        foreach ($info['events'] as $eventId => $title) {
            $greet[$eventId] = ['name' => $title, 'off' => true] + $banner($eventId, sprintf(__('Happy %s!', 'tempora-sole'), $title));
        }
        $list['regional-greetings-es'] = [
            'group' => 'local', 'name' => sprintf(__('Greetings: %s', 'tempora-sole'), $info['title']), 'for' => ['community', 'services', 'food', 'shop'], 'color' => '#7a3e9d', 'packs' => ['regional-es'], 'pieces' => $greet, 'loose' => true,
            'help' => __('A short greeting on the celebrations of your region. They all come unticked: tick yours and change the words if you like.', 'tempora-sole'),
        ];

        // Los festivos que suelen dar un fin de semana largo.
        $civicInfo = tempora_packs()->describe('civic-es', get_locale(), $hemisphere);
        $away = [];
        foreach (['es-labour', 'es-assumption', 'es-national', 'es-all-saints', 'es-constitution'] as $eventId) {
            /* translators: %s: holiday name, such as “National Day of Spain” */
            $away[$eventId] = ['name' => $civicInfo['events'][$eventId] ?? $eventId] + $banner($eventId, sprintf(__('%s: [Write your getaway, menu or plan for those days…]', 'tempora-sole'), $civicInfo['events'][$eventId] ?? $eventId), 7, $eventId === 'es-constitution' ? 2 : 0);
        }
        $list['getaways-es'] = [
            'group' => 'local', 'name' => __('Getaways on public holidays', 'tempora-sole'), 'for' => ['food', 'services', 'shop'], 'color' => '#0f4c5c', 'packs' => ['civic-es'], 'pieces' => $away, 'loose' => true,
            'help' => __('A week before the public holidays that often make a long weekend, a notice with your getaway, menu or plan. December 6 lasts until December 8. Untick the ones you do not need.', 'tempora-sole'),
        ];
    }

    // Un aviso por cada festivo del país, la víspera y el propio día.
    if ($civic !== '') {
        $info = tempora_packs()->describe($civic, get_locale(), $hemisphere);
        $pieces = [];
        foreach ($info['events'] as $eventId => $title) {
            /* translators: %s: holiday name */
            $pieces[$eventId] = $banner($eventId, sprintf(__('Closed for the holiday: %s', 'tempora-sole'), $title), 1);
        }
        // Felicitar sin cerrar ni vender. Fuera los días de duelo o recuerdo: no se felicitan.
        $greet = [];
        foreach (array_diff_key($info['events'], array_flip(['es-good-friday', 'de-good-friday', 'es-all-saints', 'fr-all-saints', 'us-memorial', 'us-veterans', 'fr-armistice', 'fr-victory'])) as $eventId => $title) {
            /* translators: %s: holiday name, such as “Constitution Day” */
            $greet[$eventId] = ['name' => $title] + $banner($eventId, sprintf(__('Happy %s!', 'tempora-sole'), $title));
        }
        $list['public-greetings-' . strtolower($country)] = [
            /* translators: %s: name of the calendar of public holidays, such as “Public holidays in Spain” */
            'group' => 'feasts', 'name' => sprintf(__('Greetings: %s', 'tempora-sole'), $info['title']), 'for' => ['community', 'services', 'food', 'shop'], 'color' => '#7a3e9d', 'packs' => [$civic], 'pieces' => $greet, 'loose' => true,
            'help' => __('A short greeting on each public holiday, without closing or selling anything. Untick the days you do not want to greet and change the words if you like.', 'tempora-sole'),
        ];
        $list['public-holidays-' . strtolower($country)] = [
            'group' => 'closed', 'name' => $info['title'], 'for' => ['food', 'services'], 'color' => '#3f4b63', 'packs' => [$civic], 'pieces' => $pieces, 'loose' => true,
            'help' => __('A closing notice for each public holiday, from the day before. Remove the days you open.', 'tempora-sole'),
        ];
    }

    return $list + tempora_faith_templates($faith, $region, $banner);
}

/**
 * Las religiones cuyo año puede montar el asistente, con los calendarios que usa cada una.
 * Las que no traen ninguno se eligen con el calendario: tempora_faith_packs().
 *
 * @return array<string, array{0: string, 1: list<string>}>
 */
function tempora_faiths(): array
{
    return [
        'catholic' => [__('Catholic (Roman rite)', 'tempora-sole'), []],
        'eastern-catholic' => [__('Catholic (Byzantine rite)', 'tempora-sole'), []],
        'orthodox' => [__('Orthodox Christian', 'tempora-sole'), []],
        'jewish' => [__('Jewish', 'tempora-sole'), ['religious-judaism']],
        'muslim' => [__('Muslim', 'tempora-sole'), ['religious-islam']],
        'hindu' => [__('Hindu', 'tempora-sole'), ['religious-hinduism']],
        'buddhist' => [__('Buddhist', 'tempora-sole'), ['religious-buddhism']],
        'sikh' => [__('Sikh', 'tempora-sole'), ['religious-sikhism']],
    ];
}

function tempora_roman_calendar(): \Tempora\Liturgy\RomanCalendar
{
    static $calendar = null;

    return $calendar ??= \Tempora\Liturgy\RomanCalendar::fromFile(TEMPORA_ROOT . '/data/liturgy/roman.json');
}

/** @return array<string, string> región del calendario católico => nombre, de la más general a la más concreta */
function tempora_liturgy_regions(): array
{
    $lang = str_starts_with(get_locale(), 'es') ? 'es' : 'en';
    $regions = tempora_roman_calendar()->regions($lang);
    $names = [];
    foreach ($regions as $id => $region) {
        // «España › Diócesis de Menorca»: así se ve de dónde cuelga cada una. Europa solo se nombra sola.
        $chain = array_reverse(tempora_roman_calendar()->chain($id));
        $shown = array_filter($chain, static fn (string $r): bool => $r === $id || !in_array($r, ['general', 'europe'], true));
        $names[$id] = implode(' › ', array_map(static fn (string $r): string => $regions[$r]['title'], $shown));
    }

    return $names;
}

/** @return list<string> los paquetes de una región y de las que la contienen, el general primero */
function tempora_liturgy_packs(string $region): array
{
    $packs = array_map(
        static fn (string $r): string => $r === 'general' ? 'liturgy-roman' : 'liturgy-roman-' . $r,
        array_reverse(tempora_roman_calendar()->chain($region))
    );

    return array_values(array_intersect($packs, tempora_packs()->available()));
}

/** @return array<string, string> calendario del rito bizantino (su paquete) => nombre */
function tempora_byzantine_calendars(): array
{
    $names = [];
    foreach (['byzantine-new', 'byzantine-old', 'byzantine-gregorian'] as $pack) {
        $names[$pack] = tempora_packs()->describe($pack, get_locale())['title'];
    }

    return $names;
}

/** El calendario que sigue una religión: la región católica, uno bizantino o ninguno. Lo que no vale, al de siempre. */
function tempora_faith_calendar(string $faith, string $calendar): string
{
    return match ($faith) {
        'catholic' => isset(tempora_liturgy_regions()[$calendar]) ? $calendar : 'general',
        'orthodox', 'eastern-catholic' => isset(tempora_byzantine_calendars()[$calendar]) ? $calendar : 'byzantine-new',
        default => '',
    };
}

/** El calendario guardado en los ajustes para la religión guardada. */
function tempora_settings_calendar(array $settings): string
{
    $faith = (string) ($settings['faith'] ?? '');

    return tempora_faith_calendar($faith, (string) ($faith === 'catholic' ? ($settings['liturgy'] ?? '') : ($settings['eastern'] ?? '')));
}

/** @return list<string> los paquetes de una religión con su calendario */
function tempora_faith_packs(string $faith, string $calendar): array
{
    return match ($faith) {
        'catholic' => tempora_liturgy_packs(tempora_faith_calendar($faith, $calendar)),
        'orthodox', 'eastern-catholic' => [tempora_faith_calendar($faith, $calendar)],
        default => tempora_faiths()[$faith][1] ?? [],
    };
}

/**
 * Plantillas del año de una religión. Los textos dicen lo que se celebra, con el nombre que le da su calendario.
 *
 * @param \Closure(string, string, int=, int=): array<string, mixed> $banner
 * @return array<string, array<string, mixed>>
 */
function tempora_faith_templates(string $faith, string $region, \Closure $banner): array
{
    if (!isset(tempora_faiths()[$faith])) {
        return [];
    }
    $locale = get_locale();

    if ($faith !== 'catholic') {
        $list = [];
        // Rito bizantino: los saludos de siempre en Pascua y Navidad; los ayunos y las semanas se nombran sin más.
        $byzantine = [
            'pascha' => __('Christ is risen! Truly he is risen!', 'tempora-sole'),
            'nativity' => __('Christ is born! Glorify him!', 'tempora-sole'),
        ];
        $spans = ['nativity-fast', 'dormition-fast', 'clean-monday', 'great-lent', 'holy-week', 'bright-week'];
        foreach (tempora_faith_packs($faith, $region) as $pack) {
            $info = tempora_packs()->describe($pack, $locale);
            $pieces = [];
            foreach ($info['events'] as $eventId => $title) {
                $key = str_starts_with($pack, 'byzantine-') ? (string) preg_replace('/^byz-[a-z]+-/', '', $eventId) : '';
                /* translators: %s: name of a religious feast, such as “Rosh Hashanah” */
                $text = $byzantine[$key] ?? (in_array($key, $spans, true) ? $title : sprintf(__('Today: %s', 'tempora-sole'), $title));
                $pieces[$eventId] = ['name' => $title] + $banner($eventId, $text);
            }
            $list['faith-year-' . $pack] = [
                /* translators: %s: name of a religion's calendar, such as “Judaism” */
                'group' => 'faith', 'name' => str_starts_with($pack, 'byzantine-') ? __('The year of the Byzantine rite', 'tempora-sole') : sprintf(__('Feasts: %s', 'tempora-sole'), $info['title']), 'for' => ['faith'], 'color' => '#3f4b63', 'packs' => [$pack], 'pieces' => $pieces, 'loose' => true,
                'help' => __('A notice on each great feast of the year, its new year included, with the name it has in its calendar. Untick the ones you do not want and change the words if you like.', 'tempora-sole'),
            ];
        }

        return $list;
    }

    $packs = tempora_liturgy_packs($region);
    $ranks = tempora_roman_calendar()->ranks($region);
    $seasons = ['roman-new-year', 'roman-season-advent', 'roman-season-christmas', 'roman-season-lent', 'roman-season-easter'];
    // Días de duelo o de espera: se dice qué día es, no se felicita.
    $plain = ['roman-ash-wednesday', 'roman-good-friday', 'roman-holy-saturday', 'roman-all-souls'];
    $greetings = [
        'roman-christmas' => __('Merry Christmas!', 'tempora-sole'),
        'roman-easter' => __('Happy Easter! The Lord is risen.', 'tempora-sole'),
    ];

    $days = [];
    $times = [];
    foreach ($packs as $pack) {
        foreach (tempora_packs()->describe($pack, $locale)['events'] as $eventId => $title) {
            $key = substr($eventId, strlen('roman-'));
            if (in_array($eventId, $seasons, true)) {
                $times[$eventId] = ['name' => $title] + $banner($eventId, $title);
                continue;
            }
            $text = $greetings[$eventId] ?? (in_array($eventId, $plain, true)
                /* translators: %s: name of a liturgical day, such as “Good Friday” */
                ? sprintf(__('Today: %s', 'tempora-sole'), $title)
                /* translators: %s: name of a liturgical celebration, such as “The Assumption of the Blessed Virgin Mary” */
                : sprintf(__('Today we celebrate: %s', 'tempora-sole'), $title));
            // Vienen marcadas las solemnidades y los días del año; las fiestas y memorias, desmarcadas.
            $off = ($ranks[$key] ?? 'S') !== 'S' || in_array($key, ['mother-church', 'immaculate-heart'], true);
            $days[$eventId] = ['name' => $title, 'off' => $off] + $banner($eventId, $text);
        }
    }

    $times['roman-new-year']['text'] = __('Today the liturgical year begins: first Sunday of Advent.', 'tempora-sole');
    $times['roman-season-advent']['text'] = __('Advent: we prepare for the coming of the Lord.', 'tempora-sole');
    $times['roman-season-christmas']['text'] = __('Christmas season', 'tempora-sole');
    $times['roman-season-lent']['text'] = __('Lent: forty days on the way to Easter.', 'tempora-sole');
    $times['roman-season-easter']['text'] = __('Easter season: fifty days of joy, until Pentecost.', 'tempora-sole');

    return [
        'liturgical-year' => [
            'group' => 'faith', 'name' => __('The liturgical year, day by day', 'tempora-sole'), 'for' => ['faith'], 'color' => '#6b4e16', 'packs' => $packs, 'pieces' => $days, 'loose' => true,
            'help' => __('A notice on each solemnity and great day of the year, on the day it is kept: when two fall on the same day, it goes on the date the calendar moves it to. Feasts and memorials come unticked. It follows the calendar of your country and diocese.', 'tempora-sole'),
        ],
        'liturgical-seasons' => [
            'group' => 'faith', 'name' => __('The liturgical seasons', 'tempora-sole'), 'for' => ['faith'], 'color' => '#4a148c', 'packs' => $packs, 'pieces' => $times, 'loose' => true,
            'help' => __('The start of the liturgical year on the first Sunday of Advent, and a notice throughout Advent, Christmas, Lent and Easter.', 'tempora-sole'),
        ],
    ];
}
