<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Soil and crop advisor data
|--------------------------------------------------------------------------
| notes and names carry en / hi / kn copy. plans maps a crop to four
| catalogue slugs: base feed, balance feed, soil builder, protection.
|
| The season and month inputs use three more top-level keys:
|   seasons      - kharif, rabi and summer, with a short note each
|   stages       - the five growth stages, with a name and a note each
|   crop_cycle   - for each crop: length in months, the season it is sown
|                  in, and an ordered list of stages. Each stage has an
|                  "up_to" month and a list of [catalogue slug, reason key].
|                  The first stage whose up_to >= months completed wins.
|   season_step  - one extra product added for the chosen season, used only
|                  when the stage plan does not already contain it.
*/

return [
    'soils' => [
        'alluvial' => [
            'name' => ['en' => 'Alluvial soil', 'hi' => 'जलोढ़ मिट्टी', 'kn' => 'ಮೆಕ್ಕಲು ಮಣ್ಣು'],
            'note' => [
                'en' => 'Fertile, river-deposited soil, rich in potash and lime but often low in nitrogen.',
                'hi' => 'उपजाऊ, नदी द्वारा जमा मिट्टी, पोटाश और चूने से भरपूर लेकिन अक्सर नाइट्रोजन की कमी।',
                'kn' => 'ಫಲವತ್ತಾದ, ನದಿ ಸಾಗಿಸಿ ತಂದ ಮಣ್ಣು, ಪೊಟ್ಯಾಶ್ ಮತ್ತು ಸುಣ್ಣದಲ್ಲಿ ಸಮೃದ್ಧ ಆದರೆ ಸಾಮಾನ್ಯವಾಗಿ ಸಾರಜನಕ ಕಡಿಮೆ.',
            ],
        ],
        'black' => [
            'name' => ['en' => 'Black soil', 'hi' => 'काली मिट्टी', 'kn' => 'ಕಪ್ಪು ಮಣ್ಣು'],
            'note' => [
                'en' => 'Moisture-retentive clay soil, high in calcium and magnesium; work it when dry, never wet.',
                'hi' => 'नमी रोकने वाली चिकनी मिट्टी, कैल्शियम और मैग्नीशियम से भरपूर; सूखी हो तब जोतें, गीली में नहीं।',
                'kn' => 'ತೇವಾಂಶ ಉಳಿಸಿಕೊಳ್ಳುವ ಜೇಡಿ ಮಣ್ಣು, ಕ್ಯಾಲ್ಸಿಯಂ ಮತ್ತು ಮ್ಯಾಗ್ನೀಸಿಯಂ ಹೆಚ್ಚು; ಒಣಗಿದಾಗ ಉಳುಮೆ ಮಾಡಿ, ತೇವದಲ್ಲಿ ಬೇಡ.',
            ],
        ],
        'red' => [
            'name' => ['en' => 'Red soil', 'hi' => 'लाल मिट्टी', 'kn' => 'ಕೆಂಪು ಮಣ್ಣು'],
            'note' => [
                'en' => 'Iron-rich, well-drained soil, usually low in nitrogen, phosphorus and organic matter.',
                'hi' => 'लोहे से भरपूर, अच्छी जल निकासी वाली मिट्टी, आमतौर पर नाइट्रोजन, फॉस्फोरस और जैविक पदार्थ की कमी।',
                'kn' => 'ಕಬ್ಬಿಣ ಸಮೃದ್ಧ, ಉತ್ತಮ ನೀರು ಹರಿವಿನ ಮಣ್ಣು, ಸಾಮಾನ್ಯವಾಗಿ ಸಾರಜನಕ, ರಂಜಕ ಮತ್ತು ಸಾವಯವ ಪದಾರ್ಥ ಕಡಿಮೆ.',
            ],
        ],
        'laterite' => [
            'name' => ['en' => 'Laterite soil', 'hi' => 'लेटराइट मिट्टी', 'kn' => 'ಲ್ಯಾಟರೈಟ್ ಮಣ್ಣು'],
            'note' => [
                'en' => 'Acidic, leached soil; needs lime, organic matter and regular mulching.',
                'hi' => 'अम्लीय, बह गई मिट्टी; चूना, जैविक पदार्थ और नियमित मल्चिंग चाहिए।',
                'kn' => 'ಆಮ್ಲೀಯ, ಕೊಚ್ಚಿಹೋದ ಮಣ್ಣು; ಸುಣ್ಣ, ಸಾವಯವ ಪದಾರ್ಥ ಮತ್ತು ನಿಯಮಿತ ಮಲ್ಚಿಂಗ್ ಬೇಕು.',
            ],
        ],
        'sandy' => [
            'name' => ['en' => 'Sandy soil', 'hi' => 'रेतीली मिट्टी', 'kn' => 'ಮರಳು ಮಣ್ಣು'],
            'note' => [
                'en' => 'Light, fast-draining soil that needs frequent small feeds and heavy organic matter.',
                'hi' => 'हल्की, तेजी से सूखने वाली मिट्टी; बार-बार थोड़ी खुराक और अधिक जैविक पदार्थ चाहिए।',
                'kn' => 'ಹಗುರ, ಬೇಗ ಬತ್ತಿಹೋಗುವ ಮಣ್ಣು; ಆಗಾಗ್ಗೆ ಸಣ್ಣ ಪ್ರಮಾಣದ ಪೋಷಣೆ ಮತ್ತು ಹೆಚ್ಚು ಸಾವಯವ ಪದಾರ್ಥ ಬೇಕು.',
            ],
        ],
        'clay' => [
            'name' => ['en' => 'Clay soil', 'hi' => 'चिकनी मिट्टी', 'kn' => 'ಜೇಡಿ ಮಣ್ಣು'],
            'note' => [
                'en' => 'Heavy, slow-draining soil; build raised beds and add compost to improve structure.',
                'hi' => 'भारी, धीमी जल निकासी वाली मिट्टी; ऊँची क्यारियाँ बनाएँ और खाद मिलाएँ।',
                'kn' => 'ಭಾರೀ, ನಿಧಾನ ನೀರು ಹರಿವಿನ ಮಣ್ಣು; ಎತ್ತರದ ಪಾತಿಗಳನ್ನು ಮಾಡಿ ಗೊಬ್ಬರ ಸೇರಿಸಿ.',
            ],
        ],
    ],

    'crops' => [
        'tomato' => [
            'name' => ['en' => 'Tomato', 'hi' => 'टमाटर', 'kn' => 'ಟೊಮೆಟೊ'],
            'note' => [
                'en' => 'Feed in three splits and keep moisture even to prevent blossom-end rot.',
                'hi' => 'तीन बार में खुराक दें और फूल-सड़न रोकने के लिए नमी समान रखें।',
                'kn' => 'ಮೂರು ಹಂತಗಳಲ್ಲಿ ಪೋಷಣೆ ಕೊಡಿ ಮತ್ತು ಹೂ ಕೊಳೆತ ತಡೆಯಲು ತೇವಾಂಶ ಸಮವಾಗಿರಿಸಿ.',
            ],
        ],
        'paddy' => [
            'name' => ['en' => 'Paddy', 'hi' => 'धान', 'kn' => 'ಭತ್ತ'],
            'note' => [
                'en' => 'Keep the field shallow-flooded; split nitrogen into three doses.',
                'hi' => 'खेत में उथला पानी रखें; नाइट्रोजन तीन बार में दें।',
                'kn' => 'ಜಮೀನಿನಲ್ಲಿ ಆಳವಿಲ್ಲದ ನೀರು ಇರಿಸಿ; ಸಾರಜನಕವನ್ನು ಮೂರು ಹಂತಗಳಲ್ಲಿ ಕೊಡಿ.',
            ],
        ],
        'wheat' => [
            'name' => ['en' => 'Wheat', 'hi' => 'गेहूँ', 'kn' => 'ಗೋಧಿ'],
            'note' => [
                'en' => 'Irrigate at crown-root, tillering and grain-filling stages.',
                'hi' => 'क्राउन-रूट, कल्ले और दाना भरने की अवस्था में सिंचाई करें।',
                'kn' => 'ಕ್ರೌನ್-ರೂಟ್, ಕೊಳವೆ ಮತ್ತು ದಾನೆ ತುಂಬುವ ಹಂತಗಳಲ್ಲಿ ನೀರು ಹಾಯಿಸಿ.',
            ],
        ],
        'cotton' => [
            'name' => ['en' => 'Cotton', 'hi' => 'कपास', 'kn' => 'ಹತ್ತಿ'],
            'note' => [
                'en' => 'Watch for sucking pests early; do not over-apply nitrogen.',
                'hi' => 'शुरू में रस चूसने वाले कीटों पर नजर रखें; नाइट्रोजन अधिक न दें।',
                'kn' => 'ಆರಂಭದಲ್ಲಿ ರಸ ಹೀರುವ ಕೀಟಗಳನ್ನು ಗಮನಿಸಿ; ಸಾರಜನಕ ಹೆಚ್ಚು ಕೊಡಬೇಡಿ.',
            ],
        ],
        'sugarcane' => [
            'name' => ['en' => 'Sugarcane', 'hi' => 'गन्ना', 'kn' => 'ಕಬ್ಬು'],
            'note' => [
                'en' => 'Heavy feeder; ridge planting and trash mulching conserve moisture.',
                'hi' => 'अधिक खुराक लेने वाली फसल; मेड़ पर रोपाई और पत्तों की मल्चिंग से नमी बचती है।',
                'kn' => 'ಹೆಚ್ಚು ಪೋಷಣೆ ಬೇಕುವ ಬೆಳೆ; ಮೆಟ್ಟಿಲು ನಾಟಿ ಮತ್ತು ಎಲೆ ಮಲ್ಚಿಂಗ್ ತೇವ ಉಳಿಸುತ್ತದೆ.',
            ],
        ],
        'chilli' => [
            'name' => ['en' => 'Chilli', 'hi' => 'मिर्च', 'kn' => 'ಮೆಣಸಿನಕಾಯಿ'],
            'note' => [
                'en' => 'Well-drained raised beds and steady calcium supply prevent fruit rot.',
                'hi' => 'अच्छी जल निकासी वाली ऊँची क्यारियाँ और नियमित कैल्शियम फल सड़न रोकते हैं।',
                'kn' => 'ಉತ್ತಮ ನೀರು ಹರಿವಿನ ಎತ್ತರ ಪಾತಿಗಳು ಮತ್ತು ನಿಯಮಿತ ಕ್ಯಾಲ್ಸಿಯಂ ಹಣ್ಣು ಕೊಳೆತ ತಡೆಯುತ್ತದೆ.',
            ],
        ],
        'onion' => [
            'name' => ['en' => 'Onion', 'hi' => 'प्याज', 'kn' => 'ಈರುಳ್ಳಿ'],
            'note' => [
                'en' => 'Avoid fresh manure; stop nitrogen three weeks before harvest.',
                'hi' => 'ताजी खाद न दें; कटाई से तीन सप्ताह पहले नाइट्रोजन बंद करें।',
                'kn' => 'ತಾಜಾ ಗೊಬ್ಬರ ಬೇಡ; ಕೊಯ್ಲಿಗೆ ಮೂರು ವಾರ ಮೊದಲು ಸಾರಜನಕ ನಿಲ್ಲಿಸಿ.',
            ],
        ],
        'potato' => [
            'name' => ['en' => 'Potato', 'hi' => 'आलू', 'kn' => 'ಆಲೂಗಡ್ಡೆ'],
            'note' => [
                'en' => 'Earthing up and consistent moisture decide tuber size.',
                'hi' => 'मिट्टी चढ़ाना और समान नमी कंद का आकार तय करते हैं।',
                'kn' => 'ಮಣ್ಣು ಏರಿಸುವುದು ಮತ್ತು ಸಮ ತೇವಾಂಶ ಗೆಡ್ಡೆಯ ಗಾತ್ರ ನಿರ್ಧರಿಸುತ್ತದೆ.',
            ],
        ],
        'maize' => [
            'name' => ['en' => 'Maize', 'hi' => 'मक्का', 'kn' => 'ಮೆಕ್ಕೆಜೋಳ'],
            'note' => [
                'en' => 'Sow on ridges; zinc deficiency shows as white striping.',
                'hi' => 'मेड़ पर बोएँ; जिंक की कमी सफेद धारियों के रूप में दिखती है।',
                'kn' => 'ಮೆಟ್ಟಿಲುಗಳಲ್ಲಿ ಬಿತ್ತಿ; ಸತು ಕೊರತೆ ಬಿಳಿ ಪಟ್ಟಿಗಳಂತೆ ಕಾಣುತ್ತದೆ.',
            ],
        ],
        'groundnut' => [
            'name' => ['en' => 'Groundnut', 'hi' => 'मूँगफली', 'kn' => 'ಶೇಂಗಾ'],
            'note' => [
                'en' => 'Calcium at pegging and gypsum at flowering improve pod fill.',
                'hi' => 'सुई लगने पर कैल्शियम और फूल पर जिप्सम से फली भरती है।',
                'kn' => 'ಮೊಳಕೆ ಒತ್ತುವಾಗ ಕ್ಯಾಲ್ಸಿಯಂ ಮತ್ತು ಹೂಬಿಡುವಾಗ ಜಿಪ್ಸಂ ಫಲಿ ತುಂಬಲು ಸಹಾಯ.',
            ],
        ],
    ],

    'plans' => [
        'tomato'    => ['npk-19-19-19', 'vermicompost', 'seaweed-biostimulant', 'neem-oil'],
        'paddy'     => ['urea', 'dap-18-46-0', 'vermicompost', 'trichoderma'],
        'wheat'     => ['dap-18-46-0', 'urea', 'vermicompost', 'neem-oil'],
        'cotton'    => ['npk-19-19-19', 'mop', 'seaweed-biostimulant', 'imidacloprid'],
        'sugarcane' => ['npk-20-20-20', 'urea', 'vermicompost', 'trichoderma'],
        'chilli'    => ['npk-19-19-19', 'seaweed-biostimulant', 'vermicompost', 'neem-oil'],
        'onion'     => ['ssp', 'vermicompost', 'seaweed-biostimulant', 'trichoderma'],
        'potato'    => ['npk-20-20-20', 'mop', 'vermicompost', 'mancozeb'],
        'maize'     => ['dap-18-46-0', 'urea', 'vermicompost', 'neem-oil'],
        'groundnut' => ['ssp', 'vermicompost', 'seaweed-biostimulant', 'trichoderma'],
    ],

    'seasons' => [
        'kharif' => [
            'name' => ['en' => 'Kharif (monsoon)', 'hi' => 'खरीफ (मानसून)', 'kn' => 'ಖಾರಿಫ್ (ಮುಂಗಾರು)'],
            'note' => [
                'en' => 'Sown with the monsoon rain. Keep drainage open, split nitrogen into small doses and watch for fungal disease.',
                'hi' => 'मानसून की बारिश के साथ बोई गई फसल। पानी की निकासी रखें, नाइट्रोजन छोटे हिस्सों में दें और फफूंद रोग पर नजर रखें।',
                'kn' => 'ಮುಂಗಾರು ಮಳೆಯೊಂದಿಗೆ ಬಿತ್ತಿದ ಬೆಳೆ. ನೀರು ಹರಿಯುವ ವ್ಯವಸ್ಥೆ ಇರಿಸಿ, ಸಾರಜನಕವನ್ನು ಸಣ್ಣ ಹಂತಗಳಲ್ಲಿ ಕೊಡಿ ಮತ್ತು ಶಿಲೀಂಧ್ರ ರೋಗ ಗಮನಿಸಿ.',
            ],
        ],
        'rabi' => [
            'name' => ['en' => 'Rabi (winter)', 'hi' => 'रबी (सर्दी)', 'kn' => 'ರಬಿ (ಚಳಿಗಾಲ)'],
            'note' => [
                'en' => 'Sown in cool weather. Irrigate lightly and often; potash helps the crop stand up to cold nights.',
                'hi' => 'ठंडे मौसम में बोई गई फसल। हल्की और नियमित सिंचाई करें; पोटाश ठंडी रातों में फसल को मजबूत रखता है।',
                'kn' => 'ತಂಪಾದ ಹವೆಯಲ್ಲಿ ಬಿತ್ತಿದ ಬೆಳೆ. ಹಗುರವಾಗಿ ಮತ್ತು ಆಗಾಗ್ಗೆ ನೀರು ಹಾಯಿಸಿ; ಪೊಟಾಶ್ ಚಳಿ ರಾತ್ರಿಗಳಲ್ಲಿ ಬೆಳೆಗೆ ಬಲ ನೀಡುತ್ತದೆ.',
            ],
        ],
        'summer' => [
            'name' => ['en' => 'Summer', 'hi' => 'गर्मी', 'kn' => 'ಬೇಸಿಗೆ'],
            'note' => [
                'en' => 'Sown in hot weather. Irrigate more often, mulch the soil and feed in small doses so nothing is wasted.',
                'hi' => 'गर्म मौसम की फसल। अधिक सिंचाई करें, मल्चिंग करें और छोटी मात्रा में खाद दें ताकि कुछ बर्बाद न हो।',
                'kn' => 'ಬಿಸಿ ಹವೆಯ ಬೆಳೆ. ಹೆಚ್ಚಾಗಿ ನೀರು ಹಾಯಿಸಿ, ಮಲ್ಚಿಂಗ್ ಮಾಡಿ ಮತ್ತು ಸಣ್ಣ ಪ್ರಮಾಣದಲ್ಲಿ ಪೋಷಣೆ ಕೊಡಿ.',
            ],
        ],
    ],

    'stages' => [
        'basal' => [
            'name' => ['en' => 'Sowing and transplanting', 'hi' => 'बुआई और रोपाई', 'kn' => 'ಬಿತ್ತನೆ ಮತ್ತು ನಾಟಿ'],
            'note' => [
                'en' => 'Give the base feed now so roots are strong before the plant asks for more.',
                'hi' => 'अभी आधारभूत खाद दें ताकि पौधा और माँगने से पहले जड़ें मजबूत हों।',
                'kn' => 'ಈಗಲೇ ಆಧಾರ ಪೋಷಣೆ ಕೊಡಿ, ಸಸ್ಯ ಹೆಚ್ಚು ಕೇಳುವ ಮೊದಲು ಬೇರು ಗಟ್ಟಿಯಾಗುತ್ತದೆ.',
            ],
        ],
        'vegetative' => [
            'name' => ['en' => 'Vegetative growth', 'hi' => 'वानस्पतिक वृद्धि', 'kn' => 'ಸಸ್ಯ ಬೆಳವಣಿಗೆ'],
            'note' => [
                'en' => 'Leaves and stems are growing fast. Split the nitrogen and do not let the field go dry.',
                'hi' => 'पत्ते और तना तेजी से बढ़ रहे हैं। नाइट्रोजन बाँटकर दें और खेत सूखने न दें।',
                'kn' => 'ಎಲೆ ಮತ್ತು ಕಾಂಡ ವೇಗವಾಗಿ ಬೆಳೆಯುತ್ತಿದೆ. ಸಾರಜನಕವನ್ನು ಹಂಚಿ ಕೊಡಿ, ಜಮೀನು ಒಣಗಲು ಬಿಡಬೇಡಿ.',
            ],
        ],
        'flowering' => [
            'name' => ['en' => 'Flowering', 'hi' => 'फूल आना', 'kn' => 'ಹೂಬಿಡುವಿಕೆ'],
            'note' => [
                'en' => 'Flowering has started. Keep potash and micronutrients steady; a shortage here costs the yield.',
                'hi' => 'फूल शुरू हो गए हैं। पोटाश और सूक्ष्म पोषक स्थिर रखें; यहाँ की कमी उपज घटाती है।',
                'kn' => 'ಹೂಬಿಡುವಿಕೆ ಆರಂಭವಾಗಿದೆ. ಪೊಟಾಶ್ ಮತ್ತು ಸೂಕ್ಷ್ಮ ಪೋಷಕ ಮಟ್ಟಿಗೆ ಕೊಡಿ; ಇಲ್ಲಿ ಕೊರತೆ ಬಂದರೆ ಫಸಲು ಕಡಿಮೆಯಾಗುತ್ತದೆ.',
            ],
        ],
        'fruiting' => [
            'name' => ['en' => 'Fruit and grain filling', 'hi' => 'फल और दाना भरना', 'kn' => 'ಹಣ್ಣು ಮತ್ತು ದಾನೆ ತುಂಬುವಿಕೆ'],
            'note' => [
                'en' => 'Fruit or grain is filling. Hold back on nitrogen and keep water steady.',
                'hi' => 'फल या दाना भर रहा है। नाइट्रोजन कम रखें और पानी समान रखें।',
                'kn' => 'ಹಣ್ಣು ಅಥವಾ ದಾನೆ ತುಂಬುತ್ತಿದೆ. ಸಾರಜನಕ ಕಡಿಮೆ ಮಾಡಿ ಮತ್ತು ನೀರನ್ನು ಸಮವಾಗಿಡಿ.',
            ],
        ],
        'maturity' => [
            'name' => ['en' => 'Ripening and harvest', 'hi' => 'पकना और कटाई', 'kn' => 'ಬೆಳೆಯುವಿಕೆ ಮತ್ತು ಕೊಯ್ಲು'],
            'note' => [
                'en' => 'The crop is ripening. Stop nitrogen now and protect the harvest.',
                'hi' => 'फसल पक रही है। अब नाइट्रोजन बंद करें और उपज को बचाएँ।',
                'kn' => 'ಬೆಳೆ ಮಾಗುತ್ತಿದೆ. ಈಗ ಸಾರಜನಕ ನಿಲ್ಲಿಸಿ ಮತ್ತು ಫಸಲನ್ನು ಕಾಪಾಡಿ.',
            ],
        ],
    ],

    /*
     | month 0 = just sown / transplanted. Each stage answers for every month
     | up to its up_to value; the last entry uses 99 so it always matches.
     */
    'crop_cycle' => [
        'wheat' => [
            'months' => 5,
            'season' => 'rabi',
            'stages' => [
                [
                    'up_to' => 0,
                    'key' => 'basal',
                    'items' => [['dap-18-46-0', 'base'], ['urea', 'nitrogen'], ['vermicompost', 'organic']],
                ],
                [
                    'up_to' => 1,
                    'key' => 'vegetative',
                    'items' => [['urea', 'nitrogen'], ['azotobacter', 'micro'], ['vermicompost', 'organic']],
                ],
                [
                    'up_to' => 2,
                    'key' => 'flowering',
                    'items' => [['urea', 'nitrogen'], ['npk-19-19-19', 'micro'], ['seaweed-biostimulant', 'micro']],
                ],
                [
                    'up_to' => 3,
                    'key' => 'fruiting',
                    'items' => [['npk-19-19-19', 'balance'], ['seaweed-biostimulant', 'micro']],
                ],
                [
                    'up_to' => 99,
                    'key' => 'maturity',
                    'items' => [['seaweed-biostimulant', 'finish']],
                ],
            ],
        ],
        'paddy' => [
            'months' => 5,
            'season' => 'kharif',
            'stages' => [
                [
                    'up_to' => 0,
                    'key' => 'basal',
                    'items' => [['dap-18-46-0', 'base'], ['vermicompost', 'organic'], ['trichoderma', 'protect']],
                ],
                [
                    'up_to' => 1,
                    'key' => 'vegetative',
                    'items' => [['urea', 'nitrogen'], ['azotobacter', 'micro'], ['vermicompost', 'organic']],
                ],
                [
                    'up_to' => 2,
                    'key' => 'flowering',
                    'items' => [['urea', 'nitrogen'], ['npk-19-19-19', 'micro'], ['neem-oil', 'protect']],
                ],
                [
                    'up_to' => 3,
                    'key' => 'fruiting',
                    'items' => [['npk-19-19-19', 'balance'], ['seaweed-biostimulant', 'micro']],
                ],
                [
                    'up_to' => 99,
                    'key' => 'maturity',
                    'items' => [['seaweed-biostimulant', 'finish']],
                ],
            ],
        ],
        'maize' => [
            'months' => 4,
            'season' => 'kharif',
            'stages' => [
                [
                    'up_to' => 0,
                    'key' => 'basal',
                    'items' => [['dap-18-46-0', 'base'], ['vermicompost', 'organic']],
                ],
                [
                    'up_to' => 1,
                    'key' => 'vegetative',
                    'items' => [['urea', 'nitrogen'], ['azotobacter', 'micro']],
                ],
                [
                    'up_to' => 2,
                    'key' => 'flowering',
                    'items' => [['urea', 'nitrogen'], ['npk-19-19-19', 'micro'], ['neem-oil', 'protect']],
                ],
                [
                    'up_to' => 3,
                    'key' => 'fruiting',
                    'items' => [['npk-19-19-19', 'balance'], ['seaweed-biostimulant', 'micro']],
                ],
                [
                    'up_to' => 99,
                    'key' => 'maturity',
                    'items' => [['seaweed-biostimulant', 'finish']],
                ],
            ],
        ],
        'cotton' => [
            'months' => 7,
            'season' => 'kharif',
            'stages' => [
                [
                    'up_to' => 0,
                    'key' => 'basal',
                    'items' => [['npk-19-19-19', 'base'], ['vermicompost', 'organic'], ['trichoderma', 'protect']],
                ],
                [
                    'up_to' => 1,
                    'key' => 'vegetative',
                    'items' => [['urea', 'nitrogen'], ['azotobacter', 'micro']],
                ],
                [
                    'up_to' => 2,
                    'key' => 'flowering',
                    'items' => [['npk-19-19-19', 'base'], ['mop', 'balance'], ['neem-oil', 'protect']],
                ],
                [
                    'up_to' => 3,
                    'key' => 'flowering',
                    'items' => [['npk-19-19-19', 'base'], ['mop', 'balance'], ['seaweed-biostimulant', 'micro']],
                ],
                [
                    'up_to' => 4,
                    'key' => 'fruiting',
                    'items' => [['mop', 'balance'], ['seaweed-biostimulant', 'micro'], ['imidacloprid', 'protect']],
                ],
                [
                    'up_to' => 5,
                    'key' => 'fruiting',
                    'items' => [['mop', 'balance'], ['seaweed-biostimulant', 'micro']],
                ],
                [
                    'up_to' => 99,
                    'key' => 'maturity',
                    'items' => [['seaweed-biostimulant', 'finish']],
                ],
            ],
        ],
        'sugarcane' => [
            'months' => 11,
            'season' => 'kharif',
            'stages' => [
                [
                    'up_to' => 0,
                    'key' => 'basal',
                    'items' => [['npk-20-20-20', 'base'], ['vermicompost', 'organic'], ['trichoderma', 'protect']],
                ],
                [
                    'up_to' => 1,
                    'key' => 'vegetative',
                    'items' => [['urea', 'nitrogen'], ['azotobacter', 'micro']],
                ],
                [
                    'up_to' => 2,
                    'key' => 'vegetative',
                    'items' => [['urea', 'nitrogen'], ['vermicompost', 'organic']],
                ],
                [
                    'up_to' => 3,
                    'key' => 'vegetative',
                    'items' => [['npk-20-20-20', 'balance'], ['mop', 'balance']],
                ],
                [
                    'up_to' => 4,
                    'key' => 'vegetative',
                    'items' => [['urea', 'nitrogen'], ['mop', 'balance'], ['seaweed-biostimulant', 'micro']],
                ],
                [
                    'up_to' => 5,
                    'key' => 'vegetative',
                    'items' => [['npk-20-20-20', 'balance'], ['seaweed-biostimulant', 'micro']],
                ],
                [
                    'up_to' => 6,
                    'key' => 'flowering',
                    'items' => [['mop', 'balance'], ['seaweed-biostimulant', 'micro'], ['trichoderma', 'protect']],
                ],
                [
                    'up_to' => 7,
                    'key' => 'flowering',
                    'items' => [['urea', 'nitrogen'], ['mop', 'balance']],
                ],
                [
                    'up_to' => 8,
                    'key' => 'fruiting',
                    'items' => [['npk-20-20-20', 'base'], ['seaweed-biostimulant', 'micro']],
                ],
                [
                    'up_to' => 9,
                    'key' => 'fruiting',
                    'items' => [['mop', 'balance'], ['vermicompost', 'organic']],
                ],
                [
                    'up_to' => 99,
                    'key' => 'maturity',
                    'items' => [['seaweed-biostimulant', 'finish']],
                ],
            ],
        ],
        'chilli' => [
            'months' => 6,
            'season' => 'kharif',
            'stages' => [
                [
                    'up_to' => 0,
                    'key' => 'basal',
                    'items' => [['npk-19-19-19', 'base'], ['vermicompost', 'organic'], ['trichoderma', 'protect']],
                ],
                [
                    'up_to' => 1,
                    'key' => 'vegetative',
                    'items' => [['npk-19-19-19', 'balance'], ['azotobacter', 'micro']],
                ],
                [
                    'up_to' => 2,
                    'key' => 'flowering',
                    'items' => [['npk-19-19-19', 'balance'], ['seaweed-biostimulant', 'micro'], ['neem-oil', 'protect']],
                ],
                [
                    'up_to' => 3,
                    'key' => 'fruiting',
                    'items' => [['npk-19-19-19', 'balance'], ['seaweed-biostimulant', 'micro'], ['neem-oil', 'protect']],
                ],
                [
                    'up_to' => 4,
                    'key' => 'fruiting',
                    'items' => [['mop', 'balance'], ['seaweed-biostimulant', 'micro']],
                ],
                [
                    'up_to' => 99,
                    'key' => 'maturity',
                    'items' => [['seaweed-biostimulant', 'finish']],
                ],
            ],
        ],
        'tomato' => [
            'months' => 5,
            'season' => 'rabi',
            'stages' => [
                [
                    'up_to' => 0,
                    'key' => 'basal',
                    'items' => [['npk-19-19-19', 'base'], ['vermicompost', 'organic'], ['trichoderma', 'protect']],
                ],
                [
                    'up_to' => 1,
                    'key' => 'vegetative',
                    'items' => [['npk-19-19-19', 'balance'], ['azotobacter', 'micro']],
                ],
                [
                    'up_to' => 2,
                    'key' => 'flowering',
                    'items' => [['npk-19-19-19', 'balance'], ['seaweed-biostimulant', 'micro'], ['neem-oil', 'protect']],
                ],
                [
                    'up_to' => 3,
                    'key' => 'fruiting',
                    'items' => [['npk-19-19-19', 'balance'], ['seaweed-biostimulant', 'micro'], ['mancozeb', 'protect']],
                ],
                [
                    'up_to' => 4,
                    'key' => 'fruiting',
                    'items' => [['mop', 'balance'], ['seaweed-biostimulant', 'micro']],
                ],
                [
                    'up_to' => 99,
                    'key' => 'maturity',
                    'items' => [['seaweed-biostimulant', 'finish']],
                ],
            ],
        ],
        'onion' => [
            'months' => 4,
            'season' => 'rabi',
            'stages' => [
                [
                    'up_to' => 0,
                    'key' => 'basal',
                    'items' => [['ssp', 'base'], ['vermicompost', 'organic'], ['trichoderma', 'protect']],
                ],
                [
                    'up_to' => 1,
                    'key' => 'vegetative',
                    'items' => [['urea', 'nitrogen'], ['azotobacter', 'micro']],
                ],
                [
                    'up_to' => 2,
                    'key' => 'flowering',
                    'items' => [['npk-19-19-19', 'balance'], ['seaweed-biostimulant', 'micro'], ['neem-oil', 'protect']],
                ],
                [
                    'up_to' => 3,
                    'key' => 'fruiting',
                    'items' => [['mop', 'balance'], ['npk-19-19-19', 'balance']],
                ],
                [
                    'up_to' => 99,
                    'key' => 'maturity',
                    'items' => [['seaweed-biostimulant', 'finish']],
                ],
            ],
        ],
        'potato' => [
            'months' => 3,
            'season' => 'rabi',
            'stages' => [
                [
                    'up_to' => 0,
                    'key' => 'basal',
                    'items' => [['npk-20-20-20', 'base'], ['vermicompost', 'organic'], ['trichoderma', 'protect']],
                ],
                [
                    'up_to' => 1,
                    'key' => 'vegetative',
                    'items' => [['npk-20-20-20', 'balance'], ['urea', 'nitrogen']],
                ],
                [
                    'up_to' => 2,
                    'key' => 'fruiting',
                    'items' => [['mop', 'balance'], ['npk-20-20-20', 'balance'], ['mancozeb', 'protect']],
                ],
                [
                    'up_to' => 99,
                    'key' => 'maturity',
                    'items' => [['seaweed-biostimulant', 'finish']],
                ],
            ],
        ],
        'groundnut' => [
            'months' => 4,
            'season' => 'kharif',
            'stages' => [
                [
                    'up_to' => 0,
                    'key' => 'basal',
                    'items' => [['ssp', 'base'], ['vermicompost', 'organic'], ['trichoderma', 'protect']],
                ],
                [
                    'up_to' => 1,
                    'key' => 'vegetative',
                    'items' => [['npk-19-19-19', 'balance'], ['azotobacter', 'micro']],
                ],
                [
                    'up_to' => 2,
                    'key' => 'flowering',
                    'items' => [['ssp', 'base'], ['seaweed-biostimulant', 'micro'], ['neem-oil', 'protect']],
                ],
                [
                    'up_to' => 3,
                    'key' => 'fruiting',
                    'items' => [['ssp', 'base'], ['seaweed-biostimulant', 'micro']],
                ],
                [
                    'up_to' => 99,
                    'key' => 'maturity',
                    'items' => [['seaweed-biostimulant', 'finish']],
                ],
            ],
        ],
    ],

    /* One extra product for the weather of the chosen season. */
    'season_step' => [
        'kharif' => ['trichoderma', 'season'],
        'rabi'   => ['mop', 'season'],
        'summer' => ['vermicompost', 'season'],
    ],
];
