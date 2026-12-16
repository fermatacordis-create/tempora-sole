<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/** @return array<string, string> */
function tempora_template_groups(): array
{
    return [
        'sales' => __('Ventas', 'tempora'),
        'feasts' => __('Fiestas', 'tempora'),
        'seasons' => __('Cambio de temporada', 'tempora'),
        'closed' => __('Vacaciones y días cerrados', 'tempora'),
        'cultures' => __('Otras culturas', 'tempora'),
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
 *
 * @return array<string, array<string, mixed>>
 */
function tempora_templates(string $country, string $hemisphere, \DateTimeImmutable $now, bool $shop = false): array
{
    $south = $hemisphere === 'south';
    $civic = ['ES' => 'civic-es', 'MX' => 'civic-mx', 'FR' => 'civic-fr', 'DE' => 'civic-de', 'US' => 'civic-us', 'CN' => 'civic-cn', 'JP' => 'civic-jp'][$country] ?? '';
    $mother = ['ES' => 'mothers-day-es', 'MX' => 'mothers-day-mx', 'US' => 'mothers-day-second', 'DE' => 'mothers-day-second', 'CN' => 'mothers-day-second', 'JP' => 'mothers-day-second'][$country] ?? '';
    $father = ['ES' => 'fathers-day-es', 'MX' => 'fathers-day-june', 'FR' => 'fathers-day-june', 'US' => 'fathers-day-june', 'CN' => 'fathers-day-june', 'JP' => 'fathers-day-june'][$country] ?? '';

    $effect = static fn (string $what, string $when, string $mode = 'micro', int $before = 0, int $after = 0): array => compact('what', 'when', 'mode', 'before', 'after');
    $banner = static fn (string $when, string $text, int $before = 0, int $after = 0): array => ['what' => 'banner'] + compact('when', 'text', 'before', 'after');
    $popup = static fn (string $when, string $text, string $detail, int $before = 0): array => ['what' => 'popup'] + compact('when', 'text', 'detail', 'before');
    $count = static fn (string $when, string $text, int $before): array => ['what' => 'countdown', 'look' => 'card'] + compact('when', 'text', 'before');

    // La página la escribe y la elige el administrador.
    $page = static fn (string $when, bool $off = true, int $before = 0): array => ['what' => 'page'] + compact('when', 'off', 'before');
    $discount = static fn (string $when, string $amount, bool $off = true): array => ['what' => 'discount'] + compact('when', 'amount', 'off');

    // Las fiestas de Navidad en curso o, si ya han pasado, las siguientes.
    $christmas = (int) $now->format('Y') - ($now->format('m-d') > '01-06' ? 0 : 1);

    $list = [
        // Ventas.
        'black-friday' => [
            'group' => 'sales', 'name' => __('Black Friday', 'tempora'), 'for' => ['shop'], 'color' => '#111111', 'packs' => ['commercial'],
            'help' => __('Cuenta atrás 15 días antes, aviso la última semana, ventana en las 48 horas finales y confeti ese día.', 'tempora'),
            'pieces' => [
                'party' => $effect('confetti', 'black-friday'),
                'window' => $popup('black-friday', __('Llega el Black Friday', 'tempora'), __('Echa un vistazo a las ofertas antes de que se agoten.', 'tempora'), 2),
                'count' => $count('black-friday', __('Black Friday empieza en', 'tempora'), 15),
                'notice' => $banner('black-friday', __('Black Friday: descuentos en toda la web', 'tempora'), 7),
                'price' => $discount('black-friday', '20'),
                'page' => $page('black-friday'),
            ],
        ],
        'cyber-monday' => [
            'group' => 'sales', 'name' => __('Cyber Monday', 'tempora'), 'for' => ['shop'], 'color' => '#1d3fbf', 'packs' => ['commercial'],
            'help' => __('Un aviso el fin de semana anterior y el propio lunes.', 'tempora'),
            'pieces' => ['notice' => $banner('cyber-monday', __('Cyber Monday: últimas ofertas', 'tempora'), 2), 'price' => $discount('cyber-monday', '20')],
        ],
        'christmas-orders' => [
            'group' => 'sales', 'name' => __('Pedidos para Navidad', 'tempora'), 'for' => ['shop'], 'color' => '#8a1c2c', 'packs' => ['religious-christian'],
            'help' => __('Cuenta atrás de 15 días para comprar a tiempo.', 'tempora'),
            'pieces' => ['count' => $count('christmas', __('Pide antes de Navidad', 'tempora'), 15)],
        ],
        'winter-sales' => [
            'group' => 'sales', 'name' => __('Rebajas de enero', 'tempora'), 'for' => ['shop'], 'color' => '#b3261e', 'packs' => ['commercial'],
            'help' => __('Un aviso del 7 de enero al 28 de febrero.', 'tempora'),
            'pieces' => ['notice' => $banner('winter-sales', __('Rebajas de enero', 'tempora')), 'price' => $discount('winter-sales', '20')],
        ],
        'summer-sales' => [
            'group' => 'sales', 'name' => __('Rebajas de verano', 'tempora'), 'for' => ['shop'], 'color' => '#b5460f', 'packs' => ['commercial'],
            'help' => __('Un aviso en julio y agosto.', 'tempora'),
            'pieces' => ['notice' => $banner('summer-sales', __('Rebajas de verano', 'tempora')), 'price' => $discount('summer-sales', '20')],
        ],
        'back-to-school' => [
            'group' => 'sales', 'name' => __('Vuelta al cole', 'tempora'), 'for' => ['shop'], 'color' => '#1f5f4a', 'packs' => ['commercial'],
            'help' => __('Un aviso desde dos semanas antes del 1 de septiembre hasta dos semanas después.', 'tempora'),
            'pieces' => ['notice' => $banner('back-to-school', __('Todo listo para la vuelta al cole', 'tempora'), 14, 14)],
        ],
        'own-discount' => [
            'group' => 'sales', 'name' => __('Descuento con fecha', 'tempora'), 'for' => ['shop'], 'color' => '#b3261e', 'packs' => [], 'products' => false, 'dates' => ['', ''], 'repeat' => true,
            'help' => __('Los precios bajan solos en los productos que elijas, o en toda la tienda, y después vuelven a su sitio. También para las primeras compras.', 'tempora'),
            'pieces' => [
                'price' => $discount('', '10', false),
                'notice' => $banner('', __('{descuento} de descuento por tiempo limitado', 'tempora')),
            ],
        ],
        'own-campaign' => [
            'group' => 'sales', 'name' => __('Oferta para los primeros', 'tempora'), 'for' => ['shop'], 'color' => '#b3261e', 'packs' => [], 'products' => false, 'dates' => ['', ''], 'repeat' => true,
            'help' => __('Cae el confeti, después se abre el cartel de la oferta y, al cerrarlo, queda una barra con las compras que faltan. El precio baja solo.', 'tempora'),
            'pieces' => [
                'party' => $effect('confetti', ''),
                'window' => $popup('', __('{descuento} de descuento', 'tempora'), __('Para las {compras} primeras compras. Sin códigos: el precio ya está rebajado.', 'tempora')),
                'notice' => $banner('', __('{descuento} de descuento: quedan {quedan}', 'tempora')),
                'price' => ['show' => '1', 'max' => '50'] + $discount('', '20', false),
            ],
        ],
        'own-new' => [
            'group' => 'sales', 'name' => __('Producto nuevo', 'tempora'), 'for' => ['shop'], 'color' => '#7a3e9d', 'packs' => [], 'products' => true, 'dates' => ['', ''], 'repeat' => true,
            'help' => __('La etiqueta «Novedad» en los productos que elijas y un aviso que lleva a ellos. Con descuento para las primeras compras, si quieres.', 'tempora'),
            'pieces' => [
                'tag' => ['what' => 'label', 'when' => '', 'tag' => __('Novedad', 'tempora')],
                'notice' => $banner('', __('Ya está aquí nuestra novedad', 'tempora')),
                'price' => ['show' => '1'] + $discount('', '10'),
            ],
        ],
        'own-coupon' => [
            'group' => 'sales', 'name' => __('Cupón con fecha', 'tempora'), 'for' => ['shop'], 'color' => '#1f5f4a', 'packs' => [], 'products' => false, 'dates' => ['', ''], 'repeat' => true,
            'help' => __('Un código que solo funciona entre dos fechas, con límite de usos si quieres, y el aviso que lo anuncia.', 'tempora'),
            'pieces' => [
                'coupon' => ['what' => 'coupon', 'when' => '', 'amount' => '10', 'code' => __('GRACIAS10', 'tempora'), 'nosale' => '1'],
                'notice' => $banner('', __('Con el código {codigo} tienes un {descuento} de descuento', 'tempora')),
            ],
        ],
        'own-page' => [
            'group' => 'sales', 'name' => __('Página con fecha', 'tempora'), 'for' => ['shop', 'food', 'services', 'community'], 'color' => '#1d3fbf', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('Una página que se abre y se cierra sola, y el aviso que lleva a ella. Para una oferta, un evento o una inscripción.', 'tempora'),
            'pieces' => [
                'page' => $page('', false),
                'notice' => $banner('', __('Ya está abierta: entra a verla', 'tempora')),
            ],
        ],
        'own-offer' => [
            'group' => 'sales', 'name' => __('Mi propia oferta', 'tempora'), 'for' => ['shop', 'food'], 'color' => '#14213d', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('Un aviso entre las dos fechas que elijas.', 'tempora'),
            'pieces' => ['notice' => $banner('', __('Oferta por tiempo limitado', 'tempora'))],
        ],

        // Fiestas.
        'christmas' => [
            'group' => 'feasts', 'name' => __('Navidad', 'tempora'), 'for' => ['shop', 'food', 'services', 'community'], 'color' => '#14532d', 'packs' => ['commercial', 'religious-christian'],
            'help' => __('Luces todas las fiestas, felicitación esa semana y nieve en Nochebuena y Navidad.', 'tempora'),
            'pieces' => [
                'lights' => $effect('lights', 'christmas-campaign', 'persistent'),
                'notice' => $banner('christmas', __('¡Felices fiestas!', 'tempora'), 4, 1),
                'snow' => $effect('snow', 'christmas', 'micro', 1),
            ],
        ],
        'new-year' => [
            'group' => 'feasts', 'name' => __('Año Nuevo', 'tempora'), 'for' => ['food', 'community'], 'color' => '#14213d', 'packs' => ['commercial'],
            'help' => __('Fuegos artificiales y felicitación el 31 de diciembre y el 1 de enero.', 'tempora'),
            'pieces' => [
                'notice' => $banner('new-years-eve', __('¡Feliz Año Nuevo!', 'tempora'), 0, 1),
                'fireworks' => $effect('fireworks', 'new-years-eve', 'micro', 0, 1),
            ],
        ],
        'valentine' => [
            'group' => 'feasts', 'name' => __('San Valentín', 'tempora'), 'for' => ['shop', 'food'], 'color' => '#b3264a', 'packs' => ['commercial'],
            'help' => __('Aviso la semana anterior y corazones el 14 de febrero.', 'tempora'),
            'pieces' => [
                'notice' => $banner('valentine', __('Algo especial para San Valentín', 'tempora'), 7),
                'hearts' => $effect('hearts', 'valentine'),
            ],
        ],
        'mothers-day' => [
            'group' => 'feasts', 'name' => __('Día de la Madre', 'tempora'), 'for' => ['shop', 'food'], 'color' => '#a23b72', 'packs' => ['commercial'],
            'help' => __('Aviso la semana anterior y pétalos ese día.', 'tempora'),
            'pieces' => [
                'notice' => $banner($mother, __('Regalos para el Día de la Madre', 'tempora'), 7),
                'petals' => $effect('petals', $mother),
            ],
        ],
        'fathers-day' => [
            'group' => 'feasts', 'name' => __('Día del Padre', 'tempora'), 'for' => ['shop'], 'color' => '#1f4e79', 'packs' => ['commercial'],
            'help' => __('Un aviso la semana anterior y ese día.', 'tempora'),
            'pieces' => ['notice' => $banner($father, __('Regalos para el Día del Padre', 'tempora'), 7)],
        ],
        'halloween' => [
            'group' => 'feasts', 'name' => __('Halloween', 'tempora'), 'for' => ['food'], 'color' => '#b5460f', 'packs' => ['commercial'],
            'help' => __('Un aviso los días anteriores y hojas secas el 31 de octubre.', 'tempora'),
            'pieces' => [
                'notice' => $banner('halloween', __('Esta semana celebramos Halloween', 'tempora'), 5),
                'leaves' => $effect('leaves', 'halloween'),
            ],
        ],
        'anniversary' => [
            'group' => 'feasts', 'name' => __('Aniversario de tu negocio', 'tempora'), 'for' => ['services', 'community'], 'color' => '#7a3e9d', 'packs' => [], 'dates' => ['', ''], 'yearly' => true,
            'help' => __('Aviso y confeti en tu fecha, todos los años.', 'tempora'),
            'pieces' => [
                'notice' => $banner('', __('¡Estamos de aniversario! Gracias por acompañarnos', 'tempora')),
                'party' => $effect('confetti', ''),
            ],
        ],

        // Cierres.
        'holidays' => [
            'group' => 'closed', 'name' => __('Cerrado por vacaciones', 'tempora'), 'for' => ['shop', 'food', 'services', 'community'], 'color' => '#0f4c5c', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('Ventana al entrar y barra arriba, con el día en que vuelves.', 'tempora'),
            'pieces' => [
                'window' => $popup('', __('Estamos de vacaciones', 'tempora'), __('Volvemos el {vuelta}.', 'tempora')),
                'notice' => $banner('', __('Cerrado por vacaciones. Volvemos el {vuelta}.', 'tempora')),
            ],
        ],
        'closed-christmas' => [
            'group' => 'closed', 'name' => __('Cerrado en Navidad', 'tempora'), 'for' => ['services', 'community'], 'color' => '#14532d', 'packs' => [], 'yearly' => true,
            'dates' => [$christmas . '-12-24', ($christmas + 1) . '-01-06'],
            'help' => __('Ventana con el día en que vuelves. Cambia las fechas por las tuyas.', 'tempora'),
            'pieces' => ['window' => $popup('', __('Cerramos en Navidad', 'tempora'), __('Volvemos el {vuelta}. ¡Felices fiestas!', 'tempora'))],
        ],
        'closed-days' => [
            'group' => 'closed', 'name' => __('Cerrado unos días', 'tempora'), 'for' => ['food', 'services'], 'color' => '#3f4b63', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('Un aviso para un puente, una obra o un imprevisto.', 'tempora'),
            'pieces' => ['notice' => $banner('', __('Estamos cerrados. Abrimos el {vuelta}.', 'tempora'))],
        ],
        'special-hours' => [
            'group' => 'closed', 'name' => __('Horario especial', 'tempora'), 'for' => ['food', 'services'], 'color' => '#5b4100', 'packs' => [], 'dates' => ['', ''], 'repeat' => true,
            'help' => __('Un aviso con el horario de esos días.', 'tempora'),
            'pieces' => ['notice' => $banner('', __('Horario especial estos días: de 9 a 14 h', 'tempora'))],
        ],

        // Otras culturas.
        'chinese-new-year' => [
            'group' => 'cultures', 'name' => __('Año Nuevo chino', 'tempora'), 'for' => [], 'color' => '#a3161b', 'packs' => ['culture-chinese'],
            'help' => __('Farolillos y felicitación.', 'tempora'),
            'pieces' => [
                'lanterns' => $effect('lanterns', 'chinese-new-year', 'persistent', 0, 1),
                'notice' => $banner('chinese-new-year', __('¡Feliz Año Nuevo chino!', 'tempora'), 0, 1),
            ],
        ],
        'diwali' => [
            'group' => 'cultures', 'name' => __('Diwali', 'tempora'), 'for' => [], 'color' => '#7b2d8b', 'packs' => ['religious-hinduism'],
            'help' => __('Luces y felicitación.', 'tempora'),
            'pieces' => ['lights' => $effect('lights', 'diwali', 'persistent', 1, 1), 'notice' => $banner('diwali', __('¡Feliz Diwali!', 'tempora'), 1)],
        ],
        'eid' => [
            'group' => 'cultures', 'name' => __('Eid al-Fitr', 'tempora'), 'for' => [], 'color' => '#14532d', 'packs' => ['religious-islam'],
            'help' => __('Una felicitación al acabar Ramadán.', 'tempora'),
            'pieces' => ['notice' => $banner('eid-al-fitr', __('Eid Mubarak', 'tempora'), 0, 2)],
        ],
        'hanukkah' => [
            'group' => 'cultures', 'name' => __('Janucá', 'tempora'), 'for' => [], 'color' => '#1d3fbf', 'packs' => ['religious-judaism'],
            'help' => __('Una felicitación durante los ocho días.', 'tempora'),
            'pieces' => ['notice' => $banner('hanukkah', __('¡Feliz Janucá!', 'tempora'))],
        ],
    ];

    // Temporadas: empiezan con el solsticio o el equinoccio que toca en cada hemisferio.
    $seasons = [
        'spring' => [__('Primavera', 'tempora'), __('Ya está aquí la primavera', 'tempora'), 'petals', $south ? 'equinox-september' : 'equinox-march', '#a23b72'],
        'summer' => [__('Verano', 'tempora'), __('Ya está aquí el verano', 'tempora'), 'lensflare', $south ? 'solstice-december' : 'solstice-june', '#b5460f'],
        'autumn' => [__('Otoño', 'tempora'), __('Ya está aquí el otoño', 'tempora'), 'leaves', $south ? 'equinox-march' : 'equinox-september', '#8a3b12'],
        'winter' => [__('Invierno', 'tempora'), __('Ya está aquí el invierno', 'tempora'), 'snow', $south ? 'solstice-june' : 'solstice-december', '#1f4e79'],
    ];
    foreach ($seasons as $id => [$name, $text, $what, $when, $color]) {
        $list[$id] = [
            'group' => 'seasons', 'name' => $name, 'for' => ['shop'], 'color' => $color, 'packs' => ['seasonal-astronomical'],
            'help' => __('Aviso de nueva temporada y efecto durante la primera semana.', 'tempora'),
            'pieces' => ['notice' => $banner($when, $text, 0, 6), 'effect' => $effect($what, $when, 'micro', 0, 6)],
        ];
    }

    if (!$shop) {
        unset($list['own-discount'], $list['own-coupon'], $list['own-new'], $list['own-campaign']);
        foreach ($list as $id => $template) {
            $list[$id]['pieces'] = array_filter($template['pieces'], static fn (array $piece): bool => $piece['what'] !== 'discount');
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
            $pieces[$eventId] = $banner($eventId, sprintf(__('Cerrado por festivo: %s', 'tempora'), $title), 1);
        }
        $list['public-holidays-' . strtolower($country)] = [
            'group' => 'closed', 'name' => $info['title'], 'for' => ['food', 'services'], 'color' => '#3f4b63', 'packs' => [$civic], 'pieces' => $pieces, 'loose' => true,
            'help' => __('Un aviso de cierre por cada festivo, desde el día anterior. Quita los días en que abres.', 'tempora'),
        ];
    }

    return $list;
}
