# Demo profile photographs

The built-in OpenAI ImageGen tool generated these fictional adult portraits for the Wirechat demo from text alone. No account data, reference photos, or third-party assets went into the prompts. Keep them associated with fictional demo profiles.

The seeder uses the local JPEG files offline. File numbers correspond to the logical profile IDs. `manifest.json` records a source, permission, dimensions, MIME type and SHA-256 digest for each file.

Run the standalone verifier from the project root using PHP with GD and fileinfo.

```sh
php database/seeders/Demo/Portraits/check.php
```

It verifies the file set, manifest, decoded dimensions, contrast, unique bytes and distances between 16 × 16 grayscale thumbnails. It checks its duplicate detector against an in-memory recompressed JPEG. Review any replacements as square and circular crops as well. Pixel comparisons cannot establish that faces are distinct.

## How the assets were prepared

The prompts below are a production record. Generating new images from them can produce different people, so use the supplied JPEGs to reproduce a dataset. The pixel dimensions in the prompt describe the requested canvas. The generated atlases were 1254 × 1254 pixels, with nine 418 × 418 cells in reading order. PHP GD trimmed three pixels from every edge to exclude seams and saved each 412 × 412 crop as a quality-92 JPEG. GD scaled the final individual portrait to 512 × 512 pixels.

## Shared prompt for atlases 1–11

Each atlas used this prefix followed by its three rows. The headings list final profile IDs in grid order, from top left to bottom right. The original prompts describe the source photographs. Some photographs were reassigned to match the profile biographies, such as the recording studio for the sound engineer and the marina for the marine electrician.

```text
Use case: photorealistic-natural
Asset type: high resolution square 2048 × 2048 photo atlas. Exactly NINE equally sized SQUARE portrait photos, arranged as a perfect 3 by 3 grid edge-to-edge. No gutters, strokes, frames, inset margins, numbers, captions or typography. All nine separate photos have independent different backgrounds.
These are nine unrelated, distinct fictional adult residents of Vilnius, Lithuania, in candid personal profile photos. Photorealistic, believable, everyday skin with pores and imperfections, natural hair detail, relaxed expressions, lived-in clothes, no celebrity likenesses or identifiable brands. No filters, no beauty retouching. Vary mood, expression, light, age, body build and face shapes markedly. Use different cameras and locations, like photos individually chosen by different people for their account. No other visible people.
Each cell must show just one adult’s full head, neck and shoulders. Eyes in focus. Center the face within the cell, leaving a little room above their hair. Full head occupies about 65% of each tile's height, small enough to fit a circular avatar crop. A grid of actual square photographs, not a row of people standing together. The nine subjects in reading order are:
```

### Atlas 1 · 001, 002, 003, 004, 005, 006, 007, 008, 009

```text
Top row: (1) 37 year old Lithuanian man, senior developer with dark sandy hair cut short, slight receding hairline, neat short brown beard, friendly wire-rimmed glasses, navy hoodie, gentle smile by a bright cafe window. (2) 34 year old woman, interior designer with pale blond swept-back shoulder-length hair, thoughtful smile in a sage linen shirt, airy room with pale oak shelves in soft focus. (3) 42 year old automotive engineer, stocky Slavic man with a broad face, buzzed peppery hair, clean-shaven, wearing blue mechanic's work jacket outdoors next to a modern garage, diffuse overcast daylight.
Middle row: (4) 31 year old woman with warm brown skin, natural dark ringlet hair, small silver hoops, rust scarf, looking slightly to the side in front of autumn trees, photographer. (5) 49 year old Baltic architect, lean man with straight silver hair, a long nose and square tortoiseshell glasses in a charcoal turtleneck against the soft lines of a concrete building. (6) 28 year old fair redheaded woman with an expressive laughing smile, freckles, messy updo, ivory blouse and gold studs against a blurry brick cafe terrace, works in marketing.
Bottom row: (7) 40 year old olive skinned man with short wavy black hair and stubble, brown wool zip-up over tee, calm expression near a riverbank at last light, logistics manager. (8) 32 year old woman, graphic designer with striking straight black chin-length bob and short bangs, slight asymmetrical smile, yellow cotton top against a blue painted wall in open shade. (9) 30 year old fair-skinned man, DevOps specialist with shaggy tawny hair, faint mustache, amused expression, teal rain jacket on an overcast hiking path.
```

### Atlas 2 · 010, 011, 012, 013, 014, 015, 016, 017, 018

```text
Top row: (1) Maria, 33, dark honey-blonde outdoorsy Baltic woman in a dusty peach windbreaker with sunglasses on top of loose hair, looking towards a sunlit coast, happy traveler. (2) Pavel, 48, bald sturdy man with a thick russet mustache, weathered face and kind eyes in a green plaid flannel shirt, at a construction workshop. (3) Agne, 28, fair Lithuanian woman with ash-brown ponytail, dark eyebrows, round black glasses, crooked smile in a maroon sweater at a modern design office.
Middle row: (4) Olga, 44, plus-size Slavic woman with soft face, short chestnut curls, laughing, in a deep blue v-neck shirt seated by the window of a bakery. (5) Alexey, 31, slender man with straight dark parted hair, golden brown skin and thin silver-rim glasses, clean shaven backend developer, black graphic tee, lit by a monitor in a dim amber room. (6) Ruta, 36, Lithuanian woman with sandy brown wavy hair in a loose bun, green shirt, eyes glancing aside, posing amongst flowers in a florist stall, soft evening light.
Bottom row: (7) Sergey, 46, broad-shouldered fair man, mid-brown short hair and a graying goatee, serious expression, wearing a navy blue mechanic's zip up by a blurred industrial machine. (8) Ekaterina, 30, young woman with a sharp platinum pixie cut, freckles, one dangling silver earring, high-necked burnt orange sweater, amused eyes, art studio backdrop with soft-focus paintings. (9) Lukas, 28, sandy blond Lithuanian man, lean face, flushed cheeks, clean shaven with short hair, wearing a faded denim jacket over a white tee, natural smile on an old city side street.
```

### Atlas 3 · 019, 020, 021, 022, 067, 024, 025, 026, 055

```text
Top row: (1) Natalia, 41, polished Baltic woman with olive skin, side parted sleek dark shoulder length hair, small gold chain, cream blazer, high-windowed office, friendly smile. (2) Michal, 35, Polish man with a ruddy complexion, brushed-back light brown hair, a short chin beard, crooked nose, a striped rugby shirt, cheerful candid laugh on a sunny green lawn. (3) 56 year old bald Black man with steel gray stubble, burgundy overshirt and a natural half-smile, evening at a street market.
Middle row: (4) 27 year old woman, soft Slavic features, pale lashes and light hair under a deep purple knitted beanie, black puffer coat, small smile with fresh snow falling. (5) 33 year old man with a shaved undercut and long dark hair tied back, small silver hoop earring, olive green bomber jacket, turning to look at the camera from the passenger seat of a car. (6) 58 year old stylish woman with a short silver bob and thick red glasses, black top, open laugh in a tidy kitchen lit by morning window.
Bottom row: (7) 41 year old lean East Asian man with cropped black hair, prominent cheekbones and rectangular rimless glasses in a charcoal wool overcoat at a tram stop, thoughtful face, gray sky. (8) Tall woman of 35 with a long curly dark ponytail, long face and hazel eyes, warm smile, textured berry lilac sweater, sunlight filtering through trees at a park. (9) Stout 48 year old man with curly red and gray beard and a black wool sailing cap, pale blue fisherman's sweater at a marina looking slightly away from camera.
```

### Atlas 4 · 028, 029, 030, 083, 046, 057, 034, 035, 036

```text
Top row: (1) 47 year old woman with warm brown skin, light hazel eyes and shoulder length dark soft curls going silver, large leaf earrings, side smile in an ochre jacket under bright kitchen pendant lights. (2) 28 year old fair Nordic man with long straight pale blonde hair and sparse mustache, in a charcoal open flannel shirt over a gray tee beside a woodland pond, diffused dusk light. (3) 37 year old Slavic woman, choppy chestnut bangs, pale green eyes, small gap between teeth, broad smile in a cobalt puffer vest by a lake at midday.
Middle row: (4) 52 year old bearded man with rectangular face, full white beard, thick gray hair brushed up, tiny dark rectangular glasses, dark t-shirt on a sun-dappled terrace. (5) 35 year old East Asian woman, pulled-back jet-black hair, wispy bangs, red cotton turtleneck, serious and peaceful, contemporary library interior. (6) 39 year old man, shaved head, pale skin, flushed cheeks and pale blue eyes, wearing a sand colored polo shirt, curious expression, under trees with soft morning sun.
Bottom row: (7) 60 year old fair woman with an expressive lined face and wavy gray-blonde hair, wearing a blue scarf wrapped at the neck in a cozy bookstore, tan coat, cheerful laugh. (8) 44 year old man with a wide face and brown skin, close-cut dark hair, five o'clock shadow, friendly smile revealing dimples, blue zip hoodie on a windswept Baltic beach. (9) 31 year old woman with fair freckled skin, violet asymmetrical bob, single small silver nose ring in a dark denim jacket, looking slightly to one side with a mischievous grin in front of a brick archway.
```

### Atlas 5 · 087, 038, 039, 040, 043, 042, 041, 044, 045

```text
Top row: (1) A Polish Lithuanian man, 31, slender and clean-shaven with medium length chestnut hair, side swept and windswept, tousled and damp from exercise, in black cycling jersey in a spring meadow. (2) A Baltic woman of 44 with wavy cropped ochre blonde hair, upturned nose, pale lashes, slim black glasses, dimples, deep smile and white patterned oxford shirt, on a sunlit whitewashed balcony. (3) A square-faced Polish man, 55, with a round nose and short dark hair going grey at temples, green and blue check shirt, sitting in an office with sunset light on one cheek, confident, serious look.
Middle row: (4) A Black woman of 34 with dark brown skin and thin braids gathered on one shoulder, dimples, gold hoops, green sweater, laughing in sunlit woods. (5) A 40 year old fair man with shaved bald head, neat full reddish beard and red wool sweater, huge shoulders, easy open-mouthed laugh on a city bus. (6) A Baltic woman of 28, short chestnut side part, fair skin, narrow crooked nose, winged eyeliner, in a black blazer before a bright mural on a city street, looking over her shoulder.
Bottom row: (7) A middle-aged Polish man with purple wire frame glasses and receding light brown hair, prominent ears, smile lines, dark gray zip jacket, fishing on a lake at dawn. (8) A 52 year old full-figured woman with silver streaked long dark hair and brown eyes facing the camera, navy floral dress, small gold chain, soft warm sunlight and garden flowers behind her. (9) A young adult man aged 27 with rounded cheeks, ash brown buzzcut, faint peach fuzz, blue eyes, pale yellow t-shirt, half smiling in a cafe with a pool table in the background.
```

### Atlas 6 · 092, 047, 048, 049, 050, 051, 100, 053, 054

```text
Top row: (1) A 36 year old Polish woman with round cheeks and naturally frizzy chin-length copper curls, squinting with a joyful smile, in a blue-gray fleece at a sunny winter ski slope, bright blue sky. (2) Lithuanian man, 43, stocky, tiny stubble on jaw, bushy dark eyebrows and short combed black hair, white shirt with striped suspenders, surrounded by papers in an old wood-lined office, looking down slightly with a crooked smile. (3) A 54 year old Lithuanian woman with a wispy blonde bob, high forehead, green eyes and tortoiseshell glasses, turning her face to catch the sunset in a dark red wool cardigan on a restaurant terrace.
Middle row: (4) A Ukrainian man, 32, broad neck, pale skin, strawberry blonde crew cut with a short beard, wearing a mint green athletic hoodie in a stadium with blue seats, neutral smile. (5) A Ukrainian woman aged 27 with an angular face, high cheekbones and very long black hair tucked behind ears, small silver earrings, olive skin, warm smile, a burnt orange jacket and pale blue bandana on a cobbled street. (6) A 59 year old man with feathery gray hair, square jaw, thick pale blond eyebrows and lively blue eyes, small mustache, black fleece at the edge of a forest on a misty day, looking away.
Bottom row: (7) Ukrainian woman, 41, wiry athletic build with long dark brown hair in a windblown braid, heart-shaped face, high cheekbones and tiny freckles, smiling proudly, yellow work apron in a plant nursery. (8) A Ukrainian man, 28, curly black hair, dark mustache, small hoop through septum, very wide smile, big dimple, black wool coat over a striped scarf, near an illuminated theatre entrance at night. (9) A Ukrainian woman of 49, short platinum silver hair, warm deep laugh lines and a chipped front tooth, broad round face with large round blue glasses and denim shirt, giving an honest laugh in a tidy apartment.
```

### Atlas 7 · 027, 056, 033, 058, 059, 060, 061, 062, 063

```text
Top row: (1) Ukrainian man, 46, ruddy freckled skin, no beard, dark hair neatly parted and thin rectangular metal glasses, open tan collar, leaning back and smiling in a home radio studio. (2) A Ukrainian woman aged 33, thick eyebrow arch, tightly braided black hair, prominent cheekbones, weatherproof bright red parka against Baltic sand dunes in cloudy weather, thoughtful expression. (3) Ukrainian man, 37, heavyset with ginger hair tied in a bun and long full red beard, black polo shirt, smiling calmly against green tiled wall of a coffee shop.
Middle row: (4) Warm-hearted Ukrainian woman of 58, wavy light brown hair swept back, green eyes, yellow rain jacket under a red umbrella on a rainy park path, big open-mouthed laugh. (5) A 28 year old slim man from Ukraine with pale complexion and full lips, intense gray eyes, dark blond shaggy hair, three days stubble in a loose off-white t-shirt on a sunny rooftop, turning his head towards the camera. (6) A full-figured 40 year old chestnut haired Ukrainian woman with straight bangs and dimples, cream linen blouse, a tiny mole on cheek, side smile in an outdoor cafe with potted geraniums.
Bottom row: (7) A 54 year old Latvian man in a white sweater over blue checks, short soft gray hair, clean shaven and light hazel eyes, studying the horizon from a boat at sea with wind striking his face. (8) Latvian woman, 29, pale blonde cropped hair, violet tinted transparent spectacles, geometric earrings, faded black t-shirt, smirking confidently, warm spotlight in music rehearsal space. (9) A Latvian man, 34, bald, slim and wiry, dark neatly trimmed beard, big ears, black nylon windbreaker, smiling brightly on a footbridge in a golden autumn city park.
```

### Atlas 8 · 064, 065, 066, 023, 072, 069, 070, 071, 068

```text
Top row: (1) Latvian woman of 51, slender face with pronounced cheekbones and striking green eyes, silver brown wavy hair, smiling wistfully by a weathered turquoise wooden door, black cotton turtleneck, small red earrings. (2) A 27 year old Latvian man with short blond curls, freckles and a snub nose, beaming smile, a heather grey athletic top, mountain lake and pines behind him. (3) A 42 year old Latvian woman, warm beige skin, straight mid-length brown hair and side-swept bangs in a rust suede jacket on a rural lane, caught by a soft bright patch of sunlight, looking to the side.
Middle row: (4) A 40 year old Estonian man with a narrow face, thin moustache, short brown hair swept back and clear square glasses, blue polo in a bicycle repair workshop, natural laugh. (5) An Estonian woman, 30, light ash-blonde hair braided over one shoulder, softly tanned and broad open face, sparkling eyes and wide smile, in a green and white striped sailor shirt on a pier at the coast of the Baltic Sea. (6) A 56 year old Estonian man with short gray stubble and a bald head in a black winter coat and herringbone scarf, candid attentive glance, city lights shining behind him at twilight.
Bottom row: (7) A 37 year old Estonian woman with black wavy shoulder-length hair, plum lipstick and an oval face, wearing dangling pearl earrings and a scarlet blouse at a concert hall, smiling with lips closed. (8) A 33 year old Estonian man with dark brown skin, square jaw and dimples, very short cropped black hair and neat goatee, wearing tortoiseshell spectacles and a denim jacket over a sand colored polo shirt, outdoors near a glass building, slight smile. (9) A 59 year old Estonian woman in a teal knitted sweater with short white curls and lively blue eyes, round cheeks, half laugh seated in a cozy study.
```

### Atlas 9 · 073, 074, 075, 080, 077, 078, 079, 076, 081

```text
Top row: (1) A Mediterranean man aged 43, silver flecked dark wavy hair, deep set heavy lidded eyes and olive skin, trim black beard, linen blue shirt, serious gaze in an alley with sun on one cheek. (2) 28 year old French woman with warm dark brown skin and cropped natural curls, cream jacket and geometric silver earrings, eyes laughing in a blue dusk photo on a terrace. (3) 34 year old South Asian European man, salt and pepper beard at jaw, thick straight black hair brushed forward, deep brown eyes and long cheeks, friendly crooked smile, wearing round glasses and an olive polo on a garden swing.
Middle row: (4) 47 year old Sicilian woman with a prominent nose, chestnut hair with gray streak in an updo, deep smile lines, small gold hoop earrings, violet silk blouse and a blue pattern scarf, warmly lit dining room, serene expression. (5) A 29 year old man of mixed European and Ghanaian descent with warm brown skin, short dark twists, small patch of hair under lower lip, athletic build, happy expression in front of a graffiti wall, in a pale yellow athletic jersey. (6) 37 year old Portuguese woman, olive skin, strong thick eyebrows, long black curls, large red sunhat, visible shoulders in striped blue cotton shirt, face catching sun reflected from water by a white port building.
Bottom row: (7) Spanish man, 53, bald scalp, clean shaven, square brown glasses, cheerful round face, black mock neck with tan corduroy jacket on an art gallery staircase. (8) 32 year old European woman with soft features and beige skin, big brown eyes, wearing a pale lavender hijab, small smile at a bright tulip market. (9) A 39 year old burly Lithuanian man, shoulder length dark blond hair pushed back, pronounced blonde moustache, red plaid overshirt, broad honest grin in an old airy wooden barn.
```

### Atlas 10 · 082, 085, 084, 031, 086, 037, 088, 089, 090

```text
Top row: (1) A fair 38 year old woman, silver blonde shoulder length center part, muted red lipstick, half smile and high white lace collar, in a warmly lit bar with blurred bokeh fairy lights. (2) 30 year old Slavic man with dark brown undercut and messy top, thick eyebrows, pronounced jawline and dimples, slight side smile in a loose black shirt, large black headphones resting around his neck, old town courtyard. (3) Baltic woman, 55, deep green eyes, pale red lashes and copper curly hair, small mischievous smile, red-framed reading glasses atop her head, in a knitted moss green vest over a dress, on a cottage porch.
Middle row: (4) A 49 year old Lithuanian man with a thick gray moustache, thinning brown hair, stocky build, serious expression, blue zip up under a vivid orange vest, at a rail depot. (5) 29 year old woman with warm golden skin, black hair and brown almond shaped eyes, jasmine-white sweater, sideways glance, subtle smile, in a bright music room with a blurred guitar on a stand. (6) Slavic 34 year old man with light brown curly hair, strong chin and pale eyes, round tortoiseshell glasses, olive anorak, big wide laugh, lakeside hiking trail.
Bottom row: (7) Warm 46 year old round faced Slavic woman, dark burgundy cropped hair, a tiny silver stud in one nostril, wearing a big charcoal puffer jacket and mustard scarf on a snowy street, smiling at the first snowfall. (8) 60 year old man with shoulder length gray hair, wiry grizzled stubble and a long narrow face with weathered lines, olive complexion, dressed in traditional brown tweed, a relaxed smile as he glances away, blurred brick houses. (9) 33 year old Baltic woman with fair freckled skin, wavy light brown hair in long twin braids, dimples, green athletic t-shirt and a broad toothy smile, dappled sun, tennis courts in distance.
```

### Atlas 11 · 091, 032, 093, 094, 095, 096, 097, 098, 099

```text
Top row: (1) Man aged 36 with Lithuanian features, blond beard, broad nose and slightly protruding ears, green wool beanie and a beige canvas jacket, smiling and facing the camera on a trail in morning fog. (2) 42 year old woman with shoulder-length honey brown hair, pale hazel eyes and thick framed navy glasses, denim jumpsuit, laughing in a sunlit pottery studio. (3) 54 year old tall thin Baltic man, close cut gray hair, long face with a strong jaw, a light blue button-up shirt, half smile in a lecture room with a whiteboard in the background.
Middle row: (4) A young 27 year old Lithuanian woman with dark skin, high arched brows, long sleek black braids over one shoulder, heart-shaped face, glowing smile, tiny gold nose pin, fuchsia sweater, soft evening light on a modern bridge. (5) Fair 33 year old Lithuanian man, tousled chestnut wavy hair and green eyes, short patchy beard, amused half smile, in a forest green waterproof parka on a wet windy seashore. (6) A Baltic woman of 57 with a round smiling face, blue eyes, white short asymmetric pixie, bright crimson cat eye glasses, pearl studs and high neck burgundy silk blouse in a bright modern office against frosted panes.
Bottom row: (7) 29 year old Baltic man, strawberry blond stubble, baseball cap worn backwards and tiny silver earring, freckles, weathered denim overshirt, laughing in a restaurant under amber string lights. (8) A 38 year old European woman with thick shoulder length auburn hair swept back, distinctive strong jaw, laughing profile turned slightly toward camera, electric blue raincoat under a street awning on a rainy summer day. (9) Stocky 45 year old European man with clean shaven face and warm olive skin, dark crew cut, glasses in bright clear thick frames, composed expression, wearing a bright coral t-shirt at a plant filled sidewalk cafe.
```

## Individual portrait · profile 052

```text
Use case: photorealistic-natural
Asset type: a single square 1:1 profile photograph of one fictional Lithuanian woman aged 32 in an everyday spontaneous candid photo. She has a soft angular face and a short dark ash blonde wavy bob, small gold hoops, green eyes and a broad crooked smile, warm pink wind-flushed cheeks, a wool sweater in soft lavender. Standing outside on the old cobbled streets of Vilnius, old apricot building facade behind her softly out of focus, flattering warm light bouncing off old plaster. Realistic details and natural texture of skin, flyaway hairs caught by the sun, real life.
Composition: shoulders, full head, neck centered with just enough room above the hair and below to suit a circular avatar crop. Her head takes up about two thirds of the height of the square photo. No other visible people, no words, no watermark, no frame, no collage. No filters or beauty retouching.
```
