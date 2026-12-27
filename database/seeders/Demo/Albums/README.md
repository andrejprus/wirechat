# Дополнительные фотографии для переписок

Десять альбомов расширяют основную [подборку сцен](../Scenes/README.md) на 117 самостоятельных изображений, включая 27 уникальных фотографий для объявлений. Это синтетические иллюстрации для локальной демонстрации Wirechat. Их создали специально для этой задачи встроенным инструментом OpenAI ImageGen без сторонних исходных фотографий. Места, предметы и события вымышлены или воспроизведены приблизительно. Изображения не документируют реальные события.

Каждый исходник состоит из девяти одинаковых по размеру полей. Строки идут слева направо, сверху вниз. Из исходных листов 1254 × 1254 взяты центральные 400 × 400 пикселей каждой ячейки. PHP GD записал каждый результат в отдельный JPEG с качеством 92. [Манифест](manifest.json) содержит идентификатор, источник, сведения о назначении, SHA-256, тип и размеры для каждого файла. Чтобы проверить комплект локально, выполните `php artisan wirechat:demo:media`.

Восемь первых изображений соответствуют таким же номерам в Scenes. В историях можно чередовать кадры, сохраняя героев и предмет обсуждения. Девятый кадр предназначен для отдельного разговора в [PhotoStories](../PhotoStories.php). При замене каталога Scenes все тематические фотографии берутся из коллекции разработчика. Опция `--without-media` отключает и основные сцены, и дополнительные альбомы.

## Исходные задания для генерации

Сохранённые в репозитории JPEG воспроизводят набор побайтно. При новом запуске генератора по тому же тексту изображения будут отличаться. Для каждого из тринадцати листов к общему описанию добавлялось задание своего раздела.

Use case: photorealistic-natural. Create ONE square 2048×2048 high resolution contact sheet: an exact 3 × 3 atlas of nine distinct square photographs. The seams must be at one third and two thirds of the width and height. Absolutely no margins, headers, captions, labels, separator lines or gutters. All nine cells are edge-to-edge independent photographs; every image's main subject is centred in its own cell. Authentic pictures in a friends' private messenger gallery, taken on different days, credible real-life details, natural light and realistic scale, subtle colour variation. No legible writing, trademarks, watermarks or identifiable people. Each row, left to right:

### 1. Вильнюс

Row 1: a freshly rained-on path under pink flowering cherry trees and a curved black iron bench in Bernardine Garden in Vilnius; recognisable white neoclassical Vilnius Cathedral with its separate free standing white bell tower in evening light and a large paved square; Užupis footbridge over the narrow Vilnia River with trees and ochre plastered old houses in the background.

Row 2: lavender sunset along the Neris river with its cycleway and the modern glass towers of Vilnius on the far bank; a rooftop view across Vilnius Old Town with its very distinctive red clay tiled roofs and white baroque towers; a yellow carpet of leaves on a path through a park with tall maples in October.

Row 3: candid curbside photo of a red Vilnius city bus by a bus stop on a tree-lined street; a free outdoor exhibition of photographs of nature on black freestanding panels on a walkway; the view up to the red-brick Gediminas tower on Castle Hill, framed by bare frosty winter branches against a pale pink sky.

### 2. Разработка

Nine candid pictures from web developers' work weeks. Technical text, if any, must be out of focus; clean fictional technology, no branding, no recognizable app UI, no personal information.

Row 1: a silver laptop on a pale wood table next to a pot plant, dark editor with indistinct lines of colourful code; close photo of tactile mechanical keyboard, pumpkin-orange escape key, midnight blue and sand keycaps; oak desk with large single monitor, dark editor with soft syntax colours, black headphones, ergonomic chair and a little office plant by the window.

Row 2: top-down view of one open squared-paper notebook with neat hand sketched systems diagram, unlabeled boxes, arrows, cylinder and pencil; closeup of a server rack, bright blue cables and pale blinking lights; two unoccupied developer chairs and two screens on a long shared desk in a real studio, warm cobalt afternoon light.

Row 3: phone screen with a clean abstract messaging interface mock-up, tiny round avatars, pale blue bubbles, no readable text, lying on dark wood; a real ceramic flat white mug by a blurry monitor with a dark terminal in the background; a shot from behind an informal meetup in a small software studio, adult professionals seated facing a presenter with a simple dependency diagram on the big projector, no text, people's faces fully turned away.

### 3. Автомобили

Photographs from a Lithuanian car club, all vehicles anonymous with no logos, no readable licence plates and unmodified body lines.

Row 1: a metallic blue five door hatchback parked on a cobbled street near quiet green trees, rear three quarters, facing left; a curving stretch of blacktop by a blue lake and birch forest in Lithuania, late summer light; electric car charging cable plugged into the port on a silver hatchback, green fields behind.

Row 2: top close view of clean deep asymmetric winter tyre tread against a garage workbench; open rear boot of a family car, packed neatly for camping with navy and red duffel bags, sleeping mat and thermos; daytime passenger seat view of a modern car interior, left hand steering wheel, black dashboard, road and pine trees through windscreen.

Row 3: weekend meetup of vintage cars in the sun, row of old red and cream coupes in a car park; a red hatchback parked outdoors with fresh snow on roof and bonnet, quiet Baltic winter twilight, blue dusk; a road trip arrival, lakeside view of red brick Trakai Island Castle in autumn light across the still lake, small wooden rowboat in foreground.

### 4. Путешествия

Nine travel diary photographs of weekends away in Europe.

Row 1: Ribeira waterfront at Porto, colourful townhouses in sun, view from across the Douro river, one small rabelo boat; a narrow Italian cobblestone street with ochre stucco, green shutters and cloth hanging on lines above; Kraków main square and Renaissance cloth hall with arches and muted red tile roofs under a pale slightly cloudy sky.

Row 2: a beach in the Spanish Mediterranean, yellow and white striped umbrella in sand, turquoise water and low hills; coastal Greece, a whitewashed church with a blue dome and white houses dropping away to the very blue sea; yellow old tram on a steep narrow street of Lisbon, Portuguese tiled buildings, low sun.

Row 3: Baltic sandy coastal pinetree path opening to a quiet grey sea at sunrise; graphite carry-on and tan canvas satchel standing by a stone bench at an empty train station; candid tabletop image of an unfolded European map of Italy with a train ticket and espresso cup by a sunlit window, no readable letters.

### 5. Интерьер

Nine informal, realistic home design portfolio images of small Vilnius apartment renovations.

Row 1: bright small Nordic kitchen, white cabinets, integrated handles, oak accents, sunny window overlooking a leafy courtyard; charcoal matte kitchen cabinets, dark stone island, three small glowing pendant lamps over island; brass floor lamp with a linen shade next to a reading armchair and a walnut side table, dark blue evening.

Row 2: wall of open light oak shelving, square baskets and a few personal books and bowls with natural daylight; an architect's black ink floor plan of a compact apartment drawn on white paper on a work desk, pencil and scale rule, no writing; precisely three broad swatches of warm off-white, sage and sand colour paint on a wall, three real sample paint pots below.

Row 3: early morning light and soft shadow of window falling across wide natural oak floor planks; a finished peaceful bedroom, forest green accent wall, fresh natural linen and off-white curtains; close overhead shot of a handmade brochure of urban sketches of old shop signs and wrought iron street lanterns in Vilnius, pen drawings in a small cream paper booklet, translucent binding thread and graphite pencil, absolutely no wording.

### 6. Питомцы

Natural pet photos, lifelike ears, paws and fur, no text or people. Keep each animal recognisable.

Row 1: a classic tricolour beagle with brown ears and a slim red collar looking sideways amongst tulips in a leafy green city park, all ears and top of head in shot; pale honey yellow labrador with a turquoise collar, standing at the grassy edge of a lake, head up, full dog; short haired brown striped tabby cat with green eyes stretching sleepily on a sunny white windowsill, small pot plant nearby.

Row 2: happy little orange and white Pembroke Welsh corgi with both ears upright, running along a sunny grassy path, complete body and paws visible; cheerful fluffy golden retriever sitting on a lawn, green tennis ball in mouth; long haired white cat with pale blue eyes asleep on a blue armchair in gentle sun.

Row 3: candid top-down photo of a rope chew toy, a tennis ball and a slightly battered plush animal in a cotton basket on the floor; quiet dog exercise park at sunset with fence, agility tunnel, ramps and dogs in the distance; the same tricolour beagle with slim red collar resting his chin on a folded mustard yellow blanket at home looking sleepy at dawn.

### 7. Фотография

An amateur photographer's gallery in Lithuania.

Row 1: fire red and peach sunset reflected in the Neris river with dark trees each side, beautiful ripples as primary subject; exclusively this square is black and white, a rainy street at night, small silhouetted figure with an umbrella, wet cobbles reflect a street lamp; close photo of a prime camera lens, reflected purple lights in the glass, near an open gear bag.

Row 2: forest in pale blue early morning fog, dark evergreen silhouettes; architectural photo of a red brick late-modern corner facade with large rectangular windows at a steep angle, sky behind; dramatic hard late-day shadow of a railing and steps cast diagonally over a sunlit orange plaster wall.

Row 3: large framed landscape prints hung on white walls inside a small art gallery, spot lighting; camera mounted on tripod outdoors on a rocky embankment at dusk, pink sky; close photo of contact prints showing old town alleys spread across a wooden editing table, grease pencil and a magnifying loupe.

### 8. Еда

Homemade food diary, natural casual restaurant and kitchen snapshots. Great food texture and visible ceramics. All different tables, time of day and compositions.

Row 1: thick golden cottage-cheese pancakes, authentic syrniki with strawberries and sour cream on a blue ceramic plate; freshly baked Neapolitan margherita pizza with mozzarella and basil, one slice pulled out, wooden board; overhead photo of a bowl of creamy cacio e pepe spaghetti in pecorino and black pepper.

Row 2: white tulip latte art in a cappuccino in an earth-toned cup on a sunny stone café table; slice of cake with forest berries, redcurrants and whipped cream on a plate; bright pink Lithuanian cold beet soup šaltibarščiai, fresh dill, half boiled egg on top with a small side of potatoes.

Row 3: loaf of brown sourdough bread with scored golden crust, one slice cut to reveal crumb on linen; overhead image of a weekend brunch table for two by a window with fried eggs, tomatoes, avocado, croissants and berries; a small custard tart and espresso by the window in a Portuguese tiled café, evening light.

### 9. Технологии

Nine beautiful realistic technology lab photographs, no labels, proprietary marks, real data, company or device logos.

Row 1: home machine learning workstation with two monitors showing colourful blurred plots and a desktop tower in blue daylight; computer vision visualization of cars on a road with coloured rectangular outlines tightly drawn around each vehicle without words; artistic macro photograph of a square silicon chip on a green circuit board lit with luminous gold tones.

Row 2: close-up of simple orange and blue line graphs on midnight blue screen, no numbers, two rising lines and neat bars under them; several printed anonymized reports on a work desk, soft blurred grey lines and charts, clear glasses on the side; vivid three-dimensional scatterplot against a dark background with three loose coloured clusters of many tiny blue, red and yellow points.

Row 3: photograph of an unbranded black dual-fan graphics card lying on an antistatic mat; small friendly original white wheeled service robot with simple dark oval face and two glowing eyes in a maker lab; miniature camera recognition experiment on tabletop in daylight, webcam directed at one red ceramic cup on white card, simple desk lamp.

### 10. Барахолка

Nine real-world local classified ad images. Gentle signs of use on second-hand objects, residential photos taken in separate real flats and courtyards. Frame each item with breathing room all around, no clipping.

Row 1: complete black ergonomic task chair with black mesh back, grey armrests and caster wheels on wood flooring against soft window light, rear three-quarter view; full side view of teal step-through city bicycle with brown saddle and basket, parked in a courtyard; used silver and black mirrorless camera with pancake lens, no brand, leather strap coiled around it.

Row 2: little stack of six old clothbound books with coloured spines on an oak shelf, no text; lightly used open matte grey laptop with blue abstract desktop on table, angled view; small hand-thrown speckled green porcelain vase on sunny windowsill.

Row 3: whole natural honey wood acoustic guitar leaning on a stand against an ivory plaster wall, headstock and base fully in frame; complete round mid-century dark oak table on four tapered wooden legs by a window; set of four vintage ceramic coffee cups and matching small saucers on a table, soft amber glaze with green rims.
### 11. Вещи для объявлений, часть 1

These are believable classified pictures posted by adults in Vilnius. Show the complete object in each photo, used condition with minor natural wear, no boxes or packaging. Objects should be individually centred with room to crop 8px edges.

Row 1: a folded dark-green rain jacket with a hood and mustard drawstrings on a light oak floor; a pair of well used terracotta flower pots and a small metal gardening trowel on a balcony; a coffee hand grinder with a wood crank, dark metal body and clear glass base on a kitchen worktop.

Row 2: pale blue step stool with two wooden steps beside a pantry wall; a yellow vintage folding bicycle with black mudguards and small wheels in a residential cobblestone courtyard; a compact black film camera with a brown leather half case next to two unmarked 35mm film canisters.

Row 3: stacked large art books with colourful abstract covers on a windowsill, no text; a beechwood ukulele on a woven rug next to its dark grey unzipped cloth bag; a cream coloured cast iron enameled cooking pot with blue rim and matching lid placed beside it on a stove.

### 12. Вещи для объявлений, часть 2

Row 1: open compact 13 inch silver laptop with neutral blank blue desktop background and dark keyboard on a table near a window, one charger cable; vintage amber glass table lamp with a cream pleated shade on a bedside table; forest green watering can with removable sprinkler rose on a wood balcony beside a fern.

Row 2: an unframed ink drawing of three red-tiled rooftops in Vilnius on white paper on a table with pale blue masking tape on two corners; an almost new foldable camera tripod, 3 legs set up in a small living room with wooden parquet; a kitchen appliance white standing mixer with a metal bowl and wire whisk attachment.

Row 3: pair of black-and-white roller skates, four wheels in two pairs on each shoe, beige laces, on a dark doormat; a blue upholstered rectangular footstool on four tapered wooden legs against a light wall; an old piano accordion with cream and black keys, deep red pearl body, displayed upright on a bench.

### 13. Вещи для объявлений, часть 3

Row 1: used mustard-yellow bicycle pannier waterproof roll-top bag with two black clips resting on a wood bench near blurred bicycle; a black two-level wooden vinyl record rack containing colourful records on a living room floor; a wool brown herringbone blazer on a light wooden hanger against a white door.

Row 2: black over-ear wired headphones with a coiled cable and a padded black case on an office desk; small lilac porcelain teapot with matching lid on a linen cloth; complete found set of vintage wooden chess pieces facing each other on a folding chessboard beside a softly lit window.

Row 3: set of three herb seedlings in individual colourful small ceramic pots, basil, parsley and mint on a sunny kitchen windowsill; a small red two-person dome tent, rainfly, poles and entrance visible, pitched in a garden; black metal and wood trolley with two trays and four small casters in a bright ceramic artist's workspace.
