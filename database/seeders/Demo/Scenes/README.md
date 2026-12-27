# Demo scene media

Each numbered folder holds one square `cover.jpg`, eight chat photos named `1.jpg` through `8.jpg`, and one silent `motion.mp4`. Dialogue uses these numbers to refer to specific subjects. Keep them stable when replacing an asset. All media were made for the local demo. The files are synthetic examples, including any depictions of places, diagrams, products or documents. The application reads local files and does not contact a generation service.

[manifest.json](manifest.json) records the source, intended use, MIME type, pixel dimensions and SHA-256 digest of every asset. From the project root, check the collection with PHP, GD and Fileinfo.

```sh
php database/seeders/Demo/Scenes/check.php
```

The check decodes 90 JPEGs and inspects the MP4 headers of 10 videos. It checks topic coverage, portrait, landscape and square photos, dimensions, hashes, uniqueness, silent H.264 tracks and duration. In-memory controls exercise missing entries, wrong hashes, duplicate assets and a truncated clip. For a full independent decode with FFmpeg installed, run the following command.

```sh
for clip in database/seeders/Demo/Scenes/*/motion.mp4; do
    ffmpeg -nostdin -v error -xerror -i "$clip" -f null - || exit 1
done
```

The original collection contains 32 portrait, 42 landscape and 6 square chat images, plus 10 square covers. The 100 media files together occupy 4,618,576 bytes. All clips played through to the end in local Chromium and WebKit checks. These figures describe the source files before the demo stores attachments.

## Silent animations

[render.mjs](render.mjs) draws original artwork on an offline HTML canvas. Each clip has 120 frames at 24 fps. FFmpeg scales the 1280 × 720 drawings to 640 × 360, encodes H.264 with 4:2:0 sampling and places the index before the media data for progressive playback. There are no external inserts or soundtracks.

| Topic | Clip subject |
| --- | --- |
| 1 · Vilnius | A red bus follows the river past Gediminas Tower. |
| 2 · Programming | A request and response travel between a laptop and a server. |
| 3 · Cars | A blue car drives beside a lake. |
| 4 · Europe | A plane traces a route over mountains. |
| 5 · Home | A room gains a sofa, floor lamp, plant and framed print. |
| 6 · Pets | A beagle chases a bouncing tennis ball. |
| 7 · Photography | A camera aperture closes and reopens. |
| 8 · Cooking | Steam rises from a coffee cup. |
| 9 · AI | Signals pass between layers of a neural network. |
| 10 · Marketplace | A teal bicycle’s wheels and pedals turn. |

To render another set, use the project's Playwright with its Chromium browser and a local FFmpeg build with libx264. These tools are optional for authors. Seeding uses the checked-in clips. Supply a **new directory** and optionally one topic number. The renderer refuses to overwrite an existing directory.

```sh
node database/seeders/Demo/Scenes/render.mjs ./storage/app/demo-clips
node database/seeders/Demo/Scenes/render.mjs ./storage/app/demo-bike 10
```

After reviewing any replacement media, update its row in the manifest and rerun the checker. The packaged files keep repeated seed runs deterministic. New generation or different encoding versions may produce different bytes.

## Photo sources

The built-in OpenAI ImageGen tool generated one original grid for each topic plus a supplemental grid. No reference photos were supplied. Each returned image was 1254 × 1254 pixels. PHP GD extracted the individual crops, omitted cell boundaries, then wrote progressive JPEGs at quality 88. The covers measure 400 × 400 pixels. Chat crops preserve the intended subject and vary in aspect ratio.

Read each grid left to right, then top to bottom. In the 3 × 3 grids, cell 1 is the cover and cells 2–9 map to photos 1–8. The supplement replaces four tightly framed shots. Its cells 1–4 map to `10/1.jpg`, `10/2.jpg`, `10/7.jpg` and `6/4.jpg` respectively.

### Shared prompt

For each numbered atlas, the prompt consisted of this paragraph followed by its nine lines below.

```text
Create a single square high-resolution 2048 × 2048 photo atlas. Exactly THREE equal columns and THREE equal rows of independent square photos. Completely fill the canvas edge to edge, absolutely NO margins, NO blank strips, NO borders, NO gaps. Each photo is a self-contained centered shot with its main subject in the central 75 percent, suitable for an individual chat attachment or a circle thumbnail. Nine distinctly different photographic compositions. Realistic personal phone photos, natural colors, lifelike light and textures, varied viewpoints, clear and sharp in every cell. Each shot must remain entirely in its cell. Do not add lettering, captions, numbers, watermarks or logos. No children or recognizable people. Do not illustrate the list or add text. The subject for each position follows in strict reading order.
```

### Atlas 1 · Vilnius

```text
Top left — Sunlit Vilnius Old Town red tiled rooftops looking up to the brick red tower of Gediminas on its green hill.
Top center — A curving footpath in Bernardine Garden in Vilnius with a wrought iron bench and flowers by the path in spring.
Top right — Vilnius Cathedral Square, the white neoclassical portico and its separate slender white bell tower stand against a cool blue sky.
Middle left — Bohemian Užupis quarter in Vilnius, river Vilnia and a footbridge with pastel weathered buildings.
Middle center — Cycling path on grass along the Neris river in Vilnius, contemporary high-rises on the opposite bank, evening sun.
Middle right — A close steep view of the different terracotta clay tile roofs of Vilnius, dormer windows and chimneys.
Bottom left — An autumn park with glowing gold maple trees and fallen leaves against a blue sky.
Bottom center — A modern red Vilnius city bus in profile at an urban stop, muted cloudy daylight.
Bottom right — Outdoor photography exhibition, large unlettered nature photographs mounted on a row of black freestanding frames in a leafy city plaza.
```

### Atlas 2 · Programming

```text
Top left — Wide view of a beautiful home programming studio bathed in golden hour sunlight, large dark monitor with multicolor code, desk lamp, plants, keyboard.
Top center — Open silver laptop with colorful code on a dark screen on a blue cafe table by a rainy window.
Top right — Close detail of a compact mechanical keyboard with ivory, green and ochre keycaps, low side perspective.
Middle left — Portrait of a large wide desktop monitor with dark theme programming editor on a walnut desk against an exposed brick wall.
Middle center — An open squared paper notebook on a table, hand drawn software architecture flowchart made of connected arrow boxes in blue and red ink without words, pencil.
Middle right — Tight shot of a server rack, rows of patch panels with neatly arcing blue and yellow network cables.
Bottom left — Pair programming setup, two chairs side by side at a long desk with dual displays in a sunlit coworking office.
Bottom center — Top view of black smartphone on pale oak table showing a clean coral and pale-blue mobile app interface mockup, colorful blocks and icon navigation.
Bottom right — Close profile of a white ceramic cup of black coffee in front of blurred green command-line terminal, dark desk in a dim room.
```

### Atlas 3 · Lithuanian car club

```text
Top left — A silver station wagon driving along a two-lane rural Lithuanian road with birches, sunny low amber light.
Top center — Full parked deep blue compact hatchback photographed at three-quarter angle against an urban concrete backdrop.
Top right — A pretty winding paved road bends along a blue lake surrounded by pines in summer.
Middle left — Detail of a charging plug with thick cable connected to pearl white electric car, charging post behind.
Middle center — Low detailed side view of a single black winter tyre, strong tread and alloy rim on a grey driveway.
Middle right — Open boot of an estate car loaded with olive camping bags, rolled sleeping mat and orange tent bag.
Bottom left — View from driver seat of a clean modern car interior, steering wheel, tan seats and console, countryside through glass.
Bottom center — Informal car meet with a row of colorful European classic cars parked on cobblestones.
Bottom right — A red compact car parked on fresh snow by a wintry forest at blue hour.
```

### Atlas 4 · Europe travel

```text
Top left — Scenic turquoise Alpine lake in the Italian Alps with a wooden dock and distant snow-flecked peaks in early morning light.
Top center — Porto Ribeira waterfront, little traditional boats moored on the Douro river with colorful facades on opposite bank.
Top right — A winding old Italian alley, terracotta houses, laundry strung overhead, vintage green scooter.
Middle left — Krakow main square, Renaissance cloth hall with arched arcade, brown cobbles and market umbrellas.
Middle center — A sandy Spanish Mediterranean beach with blue-striped sun umbrellas and warm sunlight.
Middle right — Greek island coast, white Cycladic terraces and blue domes above the blue Aegean Sea.
Bottom left — Classic yellow tram on narrow sloping Lisbon street, tiled facades.
Bottom center — Mossy Baltic pine forest in low golden sunlight by the dunes.
Bottom right — A navy carry-on roller suitcase with a mustard weekend bag at a train station, warm backlight.
```

### Atlas 5 · Home renovation

```text
Top left — Stylish modern Baltic apartment interior, light oak floor, low cream sofa, a plant, sun through linen curtains.
Top center — Bright cream and white Scandinavian kitchen washed by window daylight, simple white cabinetry and wooden worktop.
Top right — Sophisticated charcoal kitchen with walnut island and lit brass pendant lights.
Middle left — A frosted globe table lamp glowing on a nightstand in a deep blue bedroom.
Middle center — Organized built-in light oak shelves with baskets, books and covered storage boxes.
Middle right — Neat architectural plan of a compact two-bedroom apartment with walls, doors and minimalist furniture symbols on white paper, ruler and pencil nearby, top-down.
Bottom left — Several muted sage, cream and ochre paint swatches painted directly on a white wall under side lighting, little paint tins below.
Bottom center — Close interior detail of newly laid oak herringbone parquet wooden floor in slanted light.
Bottom right — Freshly renovated bedroom with sage-coloured wall, ivory bedding, wood bed and natural linen curtains.
```

### Atlas 6 · Friendly pets

```text
Top left — A joyful small tricolor beagle and a short-haired ginger cat snuggled side by side looking at the camera on a neutral couch.
Top center — Bruno, a happy brown white and black tricolour beagle with floppy ears and red collar among spring flowers.
Top right — Luna, a sweet pale yellow Labrador retriever with a turquoise collar, relaxed and looking into the camera on the shore of a lake.
Middle left — Oliver, brown mackerel tabby domestic cat with amber eyes and dark stripes sitting by a windowsill.
Middle center — Moka, playful red and white Pembroke Welsh corgi with short legs and upright ears running through green grass.
Middle right — Simba, a fluffy golden retriever dog with a tennis ball in the mouth at the park in warm sunshine.
Bottom left — Bella, elegant fluffy white cat with blue eyes perched on a faded blue armchair.
Bottom center — A pile of dog toys, braided rope knot, green tennis ball and orange rubber chew toy on a rug, no animals.
Bottom right — A fenced dog park with agility ramps, a tunnel, birch trees and two dogs playing in the distance.
```

### Atlas 7 · Photography club

```text
Top left — Vintage black and silver 35mm film camera seen slightly from above, large lens facing us, photography strap on a wooden surface in window light.
Top center — Brilliant sunset orange reflection on a river with dark silhouettes of trees, long exposure.
Top right — Black and white city photograph, rain on pavement, strong contrast, distant adult silhouette with umbrella.
Middle left — Close-up of a large black professional camera lens showing polished glass and violet reflections against a black background.
Middle center — Misty conifer woodland with layers of soft fog and diffuse early blue light.
Middle right — Geometric urban street architecture study, red brick and glass facade at a striking corner in warm light.
Bottom left — Hard diagonal shadows of an iron staircase cast across an amber plaster wall, abstract minimal photography.
Bottom center — Several beautiful landscape prints in black frames on a minimalist white gallery wall, track lighting.
Bottom right — A proper three-legged camera tripod with a camera mounted at the top on a rocky coast at twilight.
```

### Atlas 8 · Cooking club

```text
Top left — Abundant rustic Italian antipasti spread, ripe tomatoes, mozzarella, basil, olives and focaccia on a sunny table seen from above.
Top center — Breakfast plate with three small thick golden syrniki cottage cheese pancakes, sour cream and fresh raspberries.
Top right — Neapolitan margherita pizza with puffy charred crust, fresh basil and melted mozzarella on wooden board.
Middle left — Spaghetti in a rich red Italian tomato sauce with parmesan on a white plate, a fork alongside.
Middle center — Cappuccino with delicate rosetta latte art in a tan ceramic cup on saucer at a cafe.
Middle right — A slice of creamy berry tart with fresh blueberries and raspberries, small dessert fork, afternoon light.
Bottom left — A vivid pink Lithuanian cold beetroot kefir soup šaltibarščiai topped with dill, cucumbers and boiled egg, boiled potatoes alongside.
Bottom center — Close-up of a sliced sourdough loaf, rustic golden brown crust, open crumb, flour on a linen cloth.
Bottom right — Relaxed brunch table by a window, eggs, avocado toasts, croissants, berries and orange juice in glasses.
```

### Atlas 9 · Applied artificial intelligence

```text
Top left — Expressive abstract digital artwork of a glowing turquoise network of particles and golden connections forming a sphere on midnight blue.
Top center — Machine learning workstation, two screens with colourful charts and dark code, black PC tower beneath, window light.
Top right — Computer vision demonstration showing an urban street with cars, each car individually bounded by a thin bright colored rectangle without labels.
Middle left — Macro photo of square silicon processor chip with intricate exposed copper tracks on a dark circuit board.
Middle center — Close up of a monitor showing a clean blue and orange data chart with two smooth line graphs and a simple bar chart.
Middle right — A group of paper research documents and printed diagrams arranged on a natural wood desk, simple binder clips, reading glasses.
Bottom left — Abstract scientific visualization of embeddings, several distinct separated clusters of tiny red, teal, purple and gold points floating on a very dark background.
Bottom center — High-detail product photograph of a heavy desktop GPU graphics card on a workbench, black cooler with two fans and gold connector.
Bottom right — Small white laboratory service robot with articulated arms and a black face visor in a clean modern lab.
```

### Atlas 10 · Second-hand marketplace

```text
Top left — An attractive flea market table with a large mint vintage radio, small pottery and vinyl records in crates in soft morning light.
Top center — One complete black mesh high-backed office chair on a wheeled base for sale against a pale wall on light wooden floor, all wheels visible.
Top right — A complete teal city bicycle in profile leaning against brick wall, both wheels visible.
Middle left — Compact silver digital camera with short black lens and strap for sale on a light desk.
Middle center — A small stack of used colourful hardcover books on an old wood table next to a plant.
Middle right — Open grey laptop for sale on a tidy kitchen table with simple blue wallpaper on screen.
Bottom left — One handmade green glazed ceramic vase with speckled finish against warm cream background on a wooden shelf.
Bottom center — A complete acoustic guitar, wooden honey body and dark neck, leaning against a blue wall, top and bottom in frame.
Bottom right — One complete small round walnut dining table on four legs by a window on a pale oak floor, no chairs.
```

### Supplement

```text
Create a single square high-resolution photo atlas with precisely FOUR photographs in a 2 × 2 grid. All four cells are equal squares, filling the canvas, no borders or captions. Center each subject in its own square cell. VERY IMPORTANT: Leave generous REAL BACKGROUND visible on all four sides of each main object so that NOTHING is cropped off. The complete subject fills only 70% of its cell's height and width at most. Photorealistic unretouched phone photography, believable informal daylight, sharp focus, physical texture and realistic colors, for the photo attachments of a chat app. No text, no numbers, no logos, no people. Each photo is independent.
Top left — A complete black ergonomic office chair with mesh back, padded seat and headrest, adjustable armrests, five-spoke wheeled base. Slight front view like a second-hand listing. Standing against a very pale warm wall on a light oak floor, with empty space over the top of the headrest and under the wheels.
Top right — A full teal step-through city bicycle in profile, tan saddle and small metal basket, parked against an old red brick wall. The complete bicycle fits easily, both round wheels and all handlebars entirely in frame, leave room to spare either side.
Bottom left — A complete single six-string acoustic guitar with a honey-coloured front, black pickguard, and dark fretboard, in a stand against a muted blue wall on a wood floor. Show entire instrument with a broad gap between the top of the headstock and the upper image edge.
Bottom right — Moka, a happy small red and white Pembroke Welsh corgi with upright pointed ears, running towards us through green grass, both ears and paws completely visible, bright spring sunlight and blurry trees in background.
```
