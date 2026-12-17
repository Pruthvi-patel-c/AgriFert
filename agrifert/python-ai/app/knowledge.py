"""Agriculture knowledge base + answer composer (local / off-model).

The local engine answers with a *composed* reply: it finds the crop and the
intent in the question, then mixes crop facts, general guidance, tips and a
follow-up question.  Every question therefore gets a different answer, even
with no API key.

Languages: EN / HI / KN.
"""
from __future__ import annotations

import re
from typing import Dict, List, Optional

_BOM = re.compile(r'[\u200b\u200c\u200d\u200e\u200f\ufeff\u00ad]')
_TOKEN_RE = re.compile(
    r'[^\w\u0900-\u097f\u0a00-\u0a7f\u0c80-\u0cff]+'
)


def _clean(text: str) -> List[str]:
    t = _BOM.sub('', (text or '').lower())
    return [p for p in re.split(_TOKEN_RE, t) if p]


GREETING: Dict[str, str] = {
    "en": "Namaste! I am the AgriFert farming assistant. Ask me about crop cultivation, fertilisers, irrigation, soil health, pests, or plant diseases. Tell me the crop and the stage it is in, and describe the problem you see in your field.",
    "hi": "नमस्ते! मैं एग्रीफर्ट कृषि सहायक हूँ। फसल, खाद, सिंचाई, मिट्टी, कीट या पौधों के रोगों के बारे में पूछें। अपनी फसल और उसकी अवस्था बताएँ, और खेत में दिख रही समस्या लिखें।",
    "kn": "ನಮಸ್ಕಾರ! ನಾನು ಎಗ್ರಿಫರ್ಟ್ ಕೃಷಿ ಸಹಾಯಕ. ಬೆಳೆ, ಗೊಬ್ಬರ, ನೀರಾವರಿ, ಮಣ್ಣು, ಕೀಟ ಅಥವಾ ಸಸ್ಯ ರೋಗಗಳ ಬಗ್ಗೆ ಕೇಳಿ. ನಿಮ್ಮ ಬೆಳೆ ಮತ್ತು ಅದರ ಹಂತವನ್ನು ಹೇಳಿ, ಹೊಲದಲ್ಲಿ ಕಾಣುವ ಸಮಸ್ಯೆಯನ್ನು ಬರೆಯಿರಿ.",
}

CLOSE: Dict[str, str] = {
    "en": "Take good care of your field and your family. Come back when the crop stage changes.",
    "hi": "अपने खेत और परिवार का ख्याल रखें। फसल की अवस्था बदलने पर फिर आएँ।",
    "kn": "ನಿಮ್ಮ ಹೊಲ ಮತ್ತು ಕುಟುಂಬದ ಆರೈಕೆ ಮಾಡಿ. ಬೆಳೆ ಹಂತ ಬದಲಾದಾಗ ಮತ್ತೆ ಬನ್ನಿ.",
}

THANKS: Dict[str, str] = {
    "en": "Happy to help. Ask the next question any time.",
    "hi": "खुशी हुई मदद करके। अगला सवाल कभी भी पूछें।",
    "kn": "ಸಹಾಯ ಮಾಡಲು ಸಂತೋಷ. ಮುಂದಿನ ಪ್ರಶ್ನೆಯನ್ನು ಯಾವಾಗಲೂ ಕೇಳಿ.",
}

DISCLAIMER: Dict[str, str] = {
    "en": "This is a general assistant, not a replacement for your local agricultural officer or a soil test. Confirm all advice before you apply it in your field.",
    "hi": "यह एक सामान्य सहायक है, आपके स्थानीय कृषि अधिकारी या मिट्टी जांच का विकल्प नहीं। खेत में लगाने से पहले सलाह की पुष्टि करें।",
    "kn": "ಇದು ಸಾಮಾನ್ಯ ಸಹಾಯಕ, ನಿಮ್ಮ ಸ್ಥಳೀಯ ಕೃಷಿ ಅಧಿಕಾರಿ ಅಥವಾ ಮಣ್ಣಿನ ಪರೀಕ್ಷೆಗೆ ಬದಲಿ ಅಲ್ಲ. ಹೊಲದಲ್ಲಿ ಬಳಸುವ ಮೊದಲು ಸಲಹೆ ಖಚಿತಪಡಿಸಿಕೊಳ್ಳಿ.",
}

# ---------------------------------------------------------------------------
# Crops: name in each language, alias words, and short facts per topic.
# ---------------------------------------------------------------------------

CROPS: Dict[str, dict] = {
    "wheat": {
        "name": {"en": "wheat", "hi": "गेहूँ", "kn": "ಗೋಧಿ"},
        "keys": ["wheat", "gehu", "gehun", "gehoon", "गेहूं", "गेहूँ", "ಗೋಧಿ", "godhi", "triticum"],
        "facts": {
            "fertilizer": {
                "en": "Wheat takes about 48 kg nitrogen, 24 kg phosphorus and 12 kg potash per acre. Put DAP or single super phosphate with potash at sowing, then urea in two splits: at crown-root stage near 21 days and at tillering near 45 days. Extra nitrogen after flowering only makes weak straw.",
                "hi": "गेहूँ को प्रति एकड़ लगभग 48 किग्रा नाइट्रोजन, 24 किग्रा फॉस्फोरस और 12 किग्रा पोटाश चाहिए। बुवाई के समय DAP या सिंगल सुपर फॉस्फेट के साथ पोटाश डालें, फिर यूरिया दो बार में: 21 दिन पर क्राउन रूट अवस्था में और 45 दिन पर टिलरिंग में। फूल आने के बाद अधिक नाइट्रोजन सिर्फ कमजोर तना बनाती है।",
                "kn": "ಗೋಧಿಗೆ ಎಕರೆಗೆ ಸುಮಾರು 48 ಕೆಜಿ ಸಾರಜನಕ, 24 ಕೆಜಿ ರಂಜಕ ಮತ್ತು 12 ಕೆಜಿ ಪೊಟ್ಯಾಷ್ ಬೇಕು. ಬಿತ್ತನೆಯ ಸಮಯದಲ್ಲಿ DAP ಅಥವಾ ಸಿಂಗಲ್ ಸೂಪರ್ ಫಾಸ್ಫೇಟ್ ಜೊತೆ ಪೊಟ್ಯಾಷ್ ಹಾಕಿ, ನಂತರ ಯೂರಿಯಾವನ್ನು ಎರಡು ಹಂತಗಳಲ್ಲಿ ನೀಡಿ: 21 ದಿನಗಳ ಕ್ರೌನ್ ರೂಟ್ ಹಂತ ಮತ್ತು 45 ದಿನಗಳ ಟಿಲ್ಲರಿಂಗ್ ಹಂತ. ಹೂ ಬಂದ ಮೇಲೆ ಹೆಚ್ಚು ಸಾರಜನಕ ಕೇವಲ ದುರ್ಬಲ ಕಾಂಡ ನೀಡುತ್ತದೆ.",
            },
            "water": {
                "en": "Wheat needs four to five irrigations: crown root at 20-25 days, tillering, jointing, flowering and grain filling. The crown-root watering matters most; a dry spell there can cut yield by a fifth.",
                "hi": "गेहूँ को चार से पाँच सिंचाई चाहिए: 20-25 दिन पर क्राउन रूट, टिलरिंग, जॉइंटिंग, फूल और दाना भरना। क्राउन रूट की सिंचाई सबसे जरूरी है; वहाँ सूखा पड़े तो पैदावार पाँचवाँ हिस्सा तक घट सकती है।",
                "kn": "ಗೋಧಿಗೆ ನಾಲ್ಕರಿಂದ ಐದು ನೀರಾವರಿ ಬೇಕು: 20-25 ದಿನಗಳ ಕ್ರೌನ್ ರೂಟ್, ಟಿಲ್ಲರಿಂಗ್, ಜಾಯಿಂಟಿಂಗ್, ಹೂಬಿಡುವಿಕೆ ಮತ್ತು ಕಾಳು ತುಂಬುವ ಹಂತ. ಕ್ರೌನ್ ರೂಟ್ ನೀರು ಅತಿ ಮುಖ್ಯ; ಅಲ್ಲಿ ಒಣಗಿದರೆ ಇಳುವರಿ ಐದನೇ ಒಂದು ಭಾಗ ಕುಸಿಯಬಹುದು.",
            },
            "pest": {
                "en": "In wheat, watch yellow rust, termites and aphids. Use treated seed, avoid excess nitrogen, and remove volunteer plants near the field. Confirm the pest with your local officer before you spray.",
                "hi": "गेहूँ में पीला रतुआ, दीमक और माहू देखें। उपचारित बीज लें, अधिक नाइट्रोजन से बचें, और खेत के पास उगे स्वयंसेवी पौधे हटाएँ। छिड़काव से पहले स्थानीय अधिकारी से कीट की पुष्टि करें।",
                "kn": "ಗೋಧಿಯಲ್ಲಿ ಹಳದಿ ತುಕ್ಕು, ಗೆದ್ದಲು ಮತ್ತು ಸೊಂಡಿಹುಳು ನೋಡಿ. ಚಿಕಿತ್ಸೆ ಮಾಡಿದ ಬೀಜ ಬಳಸಿ, ಹೆಚ್ಚು ಸಾರಜನಕ ತಪ್ಪಿಸಿ, ಹೊಲದ ಬಳಿಯ ಕಳೆ ಸಸ್ಯಗಳನ್ನು ತೆಗೆಯಿರಿ. ಸಿಂಪಡಿಸುವ ಮೊದಲು ಸ್ಥಳೀಯ ಅಧಿಕಾರಿಯಿಂದ ಕೀಟ ಖಚಿತಪಡಿಸಿ.",
            },
            "sowing": {
                "en": "Sow wheat from late October to late November, 40-45 kg seed per acre, rows 20-22 cm apart and 5-6 cm deep. Late sowing loses roughly one percent of yield for each day of delay.",
                "hi": "गेहूँ अक्टूबर के अंत से नवंबर के अंत तक बोएँ, प्रति एकड़ 40-45 किग्रा बीज, कतारें 20-22 सेमी और गहराई 5-6 सेमी। देर से बुवाई में हर दिन पर लगभग एक प्रतिशत पैदावार घटती है।",
                "kn": "ಗೋಧಿಯನ್ನು ಅಕ್ಟೋಬರ್ ಕೊನೆಯಿಂದ ನವೆಂಬರ್ ಕೊನೆಯವರೆಗೆ ಬಿತ್ತಿ, ಎಕರೆಗೆ 40-45 ಕೆಜಿ ಬೀಜ, ಸಾಲುಗಳ ನಡುವೆ 20-22 ಸೆಂಮೀ, ಆಳ 5-6 ಸೆಂಮೀ. ತಡವಾದ ಬಿತ್ತನೆಯಲ್ಲಿ ಪ್ರತಿ ದಿನಕ್ಕೆ ಸುಮಾರು ಒಂದು ಶೇಕಡಾ ಇಳುವರಿ ಕಡಿಮೆಯಾಗುತ್ತದೆ.",
            },
            "harvest": {
                "en": "Harvest wheat when the grain is hard and the straw turns golden, about 110-140 days after sowing. Dry the grain to 12 percent moisture before you store it, or it will heat and spoil.",
                "hi": "गेहूँ तब काटें जब दाना कड़ा हो और भूसा सुनहरा हो जाए, बुवाई के लगभग 110-140 दिन बाद। भंडारण से पहले दाने में 12 प्रतिशत से अधिक नमी न रखें, वरना गर्मी से खराब होगा।",
                "kn": "ಕಾಳು ಗಟ್ಟಿಯಾಗಿ ಹುಲ್ಲು ಹಳದಿ ಬಣ್ಣಕ್ಕೆ ಬಂದಾಗ ಗೋಧಿ ಕೊಯ್ಯಿರಿ, ಬಿತ್ತನೆಯ ನಂತರ ಸುಮಾರು 110-140 ದಿನಗಳಲ್ಲಿ. ಸಂಗ್ರಹಿಸುವ ಮೊದಲು ಕಾಳಿನ ತೇವಾಂಶ 12 ಶೇಕಡಾಕ್ಕೆ ಒಣಗಿಸಿ, ಇಲ್ಲದಿದ್ದರೆ ಬಿಸಿಯಾಗಿ ಹಾಳಾಗುತ್ತದೆ.",
            },
        },
    },
    "rice": {
        "name": {"en": "rice", "hi": "धान", "kn": "ಭತ್ತ"},
        "keys": ["rice", "paddy", "dhan", "chawal", "धान", "चावल", "भात", "ಭತ್ತ", "ಅಕ್ಕಿ", "bhatta"],
        "facts": {
            "fertilizer": {
                "en": "Paddy responds well to split nitrogen. Give about 40 kg nitrogen per acre: one third before transplanting, one third at tillering and one third at panicle initiation. Add 20 kg each of phosphorus and potash at the last puddling.",
                "hi": "धान को बँटवारे में नाइट्रोजन अच्छा लगता है। प्रति एकड़ लगभग 40 किग्रा नाइट्रोजन दें: एक तिहाई रोपाई से पहले, एक तिहाई कल्ले फूटने पर और एक तिहाई बाली बनने पर। अंतिम पडलिंग में 20 किग्रा फॉस्फोरस और 20 किग्रा पोटाश भी डालें।",
                "kn": "ಭತ್ತಕ್ಕೆ ಹಂತ ಹಂತದ ಸಾರಜನಕ ಒಳ್ಳೆಯದು. ಎಕರೆಗೆ ಸುಮಾರು 40 ಕೆಜಿ ಸಾರಜನಕ ನೀಡಿ: ಮೂರನೇ ಒಂದು ಭಾಗ ನಾಟಿಗೆ ಮೊದಲು, ಮೂರನೇ ಒಂದು ಭಾಗ ಕವಲು ಹಂತದಲ್ಲಿ, ಮೂರನೇ ಒಂದು ಭಾಗ ತೆನೆ ಹಂತದಲ್ಲಿ. ಕೊನೆಯ ಕೆಸರು ಮಾಡುವಾಗ 20 ಕೆಜಿ ರಂಜಕ ಮತ್ತು 20 ಕೆಜಿ ಪೊಟ್ಯಾಷ್ ಸೇರಿಸಿ.",
            },
            "water": {
                "en": "Keep a shallow 2-5 cm water layer in paddy and let the field dry for three or four days before you irrigate again. Alternate wetting and drying saves about a quarter of the water and cuts methane.",
                "hi": "धान में 2-5 सेमी पानी की पतली परत रखें और सिंचाई से पहले खेत को तीन-चार दिन सूखने दें। बारी-बारी गीलापन और सूखा लगभग चौथाई पानी बचाता है और मीथेन घटाता है।",
                "kn": "ಭತ್ತದಲ್ಲಿ 2-5 ಸೆಂಮೀ ತೆಳು ನೀರಿನ ಪದರ ಇಡಿ ಮತ್ತು ಮತ್ತೆ ನೀರು ಹಾಕುವ ಮೊದಲು ಹೊಲವನ್ನು ಮೂರು-ನಾಲ್ಕು ದಿನ ಒಣಗಲು ಬಿಡಿ. ನೀರು ಮತ್ತು ಒಣಗಿಸುವಿಕೆಯನ್ನು ಬದಲಾಯಿಸುವುದರಿಂದ ಕಾಲು ಭಾಗ ನೀರು ಉಳಿಯುತ್ತದೆ.",
            },
            "pest": {
                "en": "In paddy, check for stem borer, brown plant hopper and leaf folder. Keep the field bunds clean, avoid excess nitrogen and drain the field for two days when hoppers build up. Confirm before you spray.",
                "hi": "धान में तना छेदक, भूरा फुदका और पत्ती लपेटक देखें। मेड़ें साफ रखें, अधिक नाइट्रोजन से बचें और फुदका बढ़ने पर खेत दो दिन सुखाएँ। छिड़काव से पहले पुष्टि करें।",
                "kn": "ಭತ್ತದಲ್ಲಿ ಕಾಂಡ ಕೊರೆಯುವ ಹುಳು, ಕಂದು ಸಿಪ್ಪೆ ಹುಳು ಮತ್ತು ಎಲೆ ಮಡಚುವ ಹುಳು ನೋಡಿ. ಮೇಡುಗಳನ್ನು ಸ್ವಚ್ಛವಾಗಿಡಿ, ಹೆಚ್ಚು ಸಾರಜನಕ ತಪ್ಪಿಸಿ, ಹುಳು ಹೆಚ್ಚಾದಾಗ ಹೊಲವನ್ನು ಎರಡು ದಿನ ಒಣಗಿಸಿ.",
            },
            "sowing": {
                "en": "For kharif paddy use 20-25 kg seed per acre in a nursery and transplant 20-25 day old seedlings at 20 by 15 cm. For direct seeding use 8-10 kg seed per acre after the first rain.",
                "hi": "खरीफ धान के लिए प्रति एकड़ 20-25 किग्रा बीज नर्सरी में डालें और 20-25 दिन की पौध 20 गुणा 15 सेमी पर रोपें। सीधी बुवाई में पहली बारिश के बाद प्रति एकड़ 8-10 किग्रा बीज लें।",
                "kn": "ಖಾರಿಫ್ ಭತ್ತಕ್ಕೆ ಎಕರೆಗೆ 20-25 ಕೆಜಿ ಬೀಜವನ್ನು ಮಡಿಲಿನಲ್ಲಿ ಬಿತ್ತಿ, 20-25 ದಿನಗಳ ಸಸಿಗಳನ್ನು 20 ಗುಣಿಸು 15 ಸೆಂಮೀ ಅಂತರದಲ್ಲಿ ನಾಟಿ ಮಾಡಿ. ನೇರ ಬಿತ್ತನೆಗೆ ಮೊದಲ ಮಳೆಯ ನಂತರ ಎಕರೆಗೆ 8-10 ಕೆಜಿ ಬೀಜ ಸಾಕು.",
            },
            "harvest": {
                "en": "Harvest paddy when 80 percent of the grains turn straw coloured, about 110-130 days after transplanting. Dry to 12-14 percent moisture in two stages before milling.",
                "hi": "धान तब काटें जब 80 प्रतिशत दाने पुआल रंग के हो जाएँ, रोपाई के लगभग 110-130 दिन बाद। मिलिंग से पहले दो चरणों में 12-14 प्रतिशत नमी तक सुखाएँ।",
                "kn": "80 ಶೇಕಡಾ ಕಾಳು ಹುಲ್ಲಿನ ಬಣ್ಣಕ್ಕೆ ಬಂದಾಗ ಭತ್ತ ಕೊಯ್ಯಿರಿ, ನಾಟಿಯ ನಂತರ ಸುಮಾರು 110-130 ದಿನಗಳಲ್ಲಿ. ಗಿರಣಿಗೆ ಮೊದಲು ಎರಡು ಹಂತಗಳಲ್ಲಿ 12-14 ಶೇಕಡಾ ತೇವಾಂಶಕ್ಕೆ ಒಣಗಿಸಿ.",
            },
        },
    },
    "cotton": {
        "name": {"en": "cotton", "hi": "कपास", "kn": "ಹತ್ತಿ"},
        "keys": ["cotton", "kapas", "kapas", "कपास", "रुई", "ಹತ್ತಿ", "hatti", "bt cotton"],
        "facts": {
            "fertilizer": {
                "en": "Cotton likes a balanced start. At sowing give about 32 kg nitrogen and 16 kg each of phosphorus and potash per acre as a basal dose, then urea plus potash at squaring and again at flowering. Potash is the one nutrient cotton cannot do without, and magnesium helps with reddening leaves.",
                "hi": "कपास को संतुलित शुरुआत चाहिए। बुवाई पर प्रति एकड़ लगभग 32 किग्रा नाइट्रोजन और 16-16 किग्रा फॉस्फोरस-पोटाश आधार खुराक दें, फिर कली अवस्था और फूल अवस्था पर यूरिया के साथ पोटाश। कपास को पोटाश सबसे जरूरी है और मैग्नीशियम पत्तों का लाल होना रोकता है।",
                "kn": "ಹತ್ತಿಗೆ ಸಮತೋಲಿತ ಆರಂಭ ಬೇಕು. ಬಿತ್ತನೆಯ ಸಮಯದಲ್ಲಿ ಎಕರೆಗೆ ಸುಮಾರು 32 ಕೆಜಿ ಸಾರಜನಕ ಮತ್ತು 16-16 ಕೆಜಿ ರಂಜಕ-ಪೊಟ್ಯಾಷ್ ತಳಪಾಯವಾಗಿ ನೀಡಿ, ನಂತರ ಮೊಗ್ಗು ಮತ್ತು ಹೂಬಿಡುವ ಹಂತದಲ್ಲಿ ಯೂರಿಯಾ ಜೊತೆ ಪೊಟ್ಯಾಷ್. ಹತ್ತಿಗೆ ಪೊಟ್ಯಾಷ್ ಅತಿ ಮುಖ್ಯ, ಮೆಗ್ನೀಸಿಯಮ್ ಎಲೆ ಕೆಂಪಾಗುವುದನ್ನು ತಡೆಯುತ್ತದೆ.",
            },
            "water": {
                "en": "Cotton is drought tolerant but gives best yield with four to six irrigations: one at square formation, one at flowering, and the rest at boll development. Never water during picking, and keep the row middles dry to limit boll rot.",
                "hi": "कपास सूखा सहन करता है, पर चार से छह सिंचाई से अच्छी पैदावार मिलती है: एक कली बनते समय, एक फूल पर और बाकी डोडे बनते समय। चुनाई के समय सिंचाई न करें और डोडे सड़न रोकने के लिए कतारों के बीच सूखा रखें।",
                "kn": "ಹತ್ತಿ ಒಣಗಿಸುವುದನ್ನು ತಾಳುತ್ತದೆ, ಆದರೆ ನಾಲ್ಕರಿಂದ ಆರು ನೀರಾವರಿಯಿಂದ ಉತ್ತಮ ಇಳುವರಿ ಸಿಗುತ್ತದೆ: ಒಂದು ಮೊಗ್ಗು ಹಂತದಲ್ಲಿ, ಒಂದು ಹೂಬಿಡುವ ಹಂತದಲ್ಲಿ, ಉಳಿದವು ಕಾಯಿ ಬೆಳೆಯುವ ಹಂತದಲ್ಲಿ. ಕೊಯ್ಲಿನ ಸಮಯದಲ್ಲಿ ನೀರು ಹಾಕಬೇಡಿ.",
            },
            "pest": {
                "en": "Cotton suffers from pink bollworm, whitefly and thrips. Use pheromone traps, keep refuge rows, and rotate chemical groups so the pest does not build resistance. Spray only above the economic threshold and never in the morning when bees are active.",
                "hi": "कपास में गुलाबी सुंडी, सफेद मक्खी और थ्रिप्स आते हैं। फेरोमोन ट्रैप लगाएँ, शरण कतारें रखें और दवाओं के समूह बदल-बदल कर लें ताकि कीट प्रतिरोधक न बने। आर्थिक सीमा से ऊपर ही छिड़काव करें और सुबह मधुमक्खियों के समय नहीं।",
                "kn": "ಹತ್ತಿಯಲ್ಲಿ ಗುಲಾಬಿ ಕಾಯಿ ಕೊರೆಯುವ ಹುಳು, ಬಿಳಿ ನೊಣ ಮತ್ತು ಥ್ರಿಪ್ಸ್ ಬರುತ್ತವೆ. ಫೆರೋಮೋನ್ ಬಲೆ ಇಡಿ, ಆಶ್ರಯ ಸಾಲುಗಳನ್ನು ಬಿಡಿ ಮತ್ತು ಔಷಧದ ಗುಂಪುಗಳನ್ನು ಬದಲಾಯಿಸಿ. ಆರ್ಥಿಕ ಮಿತಿಯ ಮೇಲೆಯೇ ಸಿಂಪಡಿಸಿ.",
            },
            "sowing": {
                "en": "Sow Bt cotton after the soil warms up, usually June to early July, 2 kg seed per acre in 75 by 30 cm spacing. Keep a refuge of 5 rows of non-Bt cotton or another crop around the field.",
                "hi": "मिट्टी गर्म होने पर बीटी कपास बोएँ, आमतौर पर जून से जुलाई के शुरू तक, प्रति एकड़ 2 किग्रा बीज, 75 गुणा 30 सेमी दूरी पर। खेत के चारों ओर 5 कतारें गैर-बीटी कपास या दूसरी फसल की शरण रखें।",
                "kn": "ಮಣ್ಣು ಬೆಚ್ಚಗಾದ ಮೇಲೆ ಬಿಟಿ ಹತ್ತಿ ಬಿತ್ತಿ, ಸಾಮಾನ್ಯವಾಗಿ ಜೂನ್‌ನಿಂದ ಜುಲೈ ಆರಂಭದವರೆಗೆ, ಎಕರೆಗೆ 2 ಕೆಜಿ ಬೀಜ, 75 ಗುಣಿಸು 30 ಸೆಂಮೀ ಅಂತರ. ಹೊಲದ ಸುತ್ತ 5 ಸಾಲು ಬಿಟಿ ಅಲ್ಲದ ಹತ್ತಿ ಇಡಿ.",
            },
            "harvest": {
                "en": "Pick cotton in three or four rounds as bolls open, in the morning after dew dries. Keep first-pick and later pick separate, clean the lint of trash, and store it dry to protect the price.",
                "hi": "डोडे खुलने पर कपास तीन-चार बार चुनें, ओस सूखने के बाद सुबह। पहली और बाद की चुनाई अलग रखें, रूई से कचरा हटाएँ और दाम बचाने के लिए सूखा भंडारण करें।",
                "kn": "ಕಾಯಿ ಒಡೆದಂತೆ ಹತ್ತಿಯನ್ನು ಮೂರು-ನಾಲ್ಕು ಸುತ್ತುಗಳಲ್ಲಿ ಕೊಯ್ಯಿರಿ, ಇಬ್ಬನಿ ಒಣಗಿದ ಮೇಲೆ ಬೆಳಗ್ಗೆ. ಮೊದಲ ಮತ್ತು ನಂತರದ ಕೊಯ್ಲನ್ನು ಬೇರೆ ಇಡಿ, ಕಸ ತೆಗೆಯಿರಿ, ಒಣದಾಗಿ ಸಂಗ್ರಹಿಸಿ.",
            },
        },
    },
    "maize": {
        "name": {"en": "maize", "hi": "मक्का", "kn": "ಮೆಕ್ಕೆಜೋಳ"},
        "keys": ["maize", "corn", "makka", "makki", "मक्का", "मकई", "ಮೆಕ್ಕೆಜೋಳ", "mekkejola", "jola"],
        "facts": {
            "fertilizer": {
                "en": "Maize is a heavy feeder. Give about 40 kg nitrogen per acre in three splits: one quarter at sowing, half at knee height and the rest at tasselling. Add 20 kg each of phosphorus and potash at sowing, and a zinc spray if new leaves turn pale.",
                "hi": "मक्का को खाद बहुत चाहिए। प्रति एकड़ लगभग 40 किग्रा नाइट्रोजन तीन बार में दें: एक चौथाई बुवाई पर, आधी घुटने तक ऊँचाई पर और बाकी तसलिंग पर। बुवाई पर 20-20 किग्रा फॉस्फोरस-पोटाश दें, नई पत्तियाँ पीली हों तो जिंक छिड़कें।",
                "kn": "ಮೆಕ್ಕೆಜೋಳಕ್ಕೆ ಹೆಚ್ಚು ಗೊಬ್ಬರ ಬೇಕು. ಎಕರೆಗೆ ಸುಮಾರು 40 ಕೆಜಿ ಸಾರಜನಕವನ್ನು ಮೂರು ಹಂತಗಳಲ್ಲಿ ನೀಡಿ: ಕಾಲು ಭಾಗ ಬಿತ್ತನೆಗೆ, ಅರ್ಧ ಮೊಣಕಾಲು ಎತ್ತರಕ್ಕೆ, ಉಳಿದದ್ದು ಹೂ ಹಂತಕ್ಕೆ. ಬಿತ್ತನೆಗೆ 20-20 ಕೆಜಿ ರಂಜಕ-ಪೊಟ್ಯಾಷ್ ಸೇರಿಸಿ.",
            },
            "water": {
                "en": "Maize needs about 45 mm of water a week. Critical stages are knee height, tasselling and grain filling; a dry spell at tasselling can cost half the yield. Avoid waterlogging, which turns leaves yellow within days.",
                "hi": "मक्का को सप्ताह में लगभग 45 मिमी पानी चाहिए। घुटने की ऊँचाई, तसलिंग और दाना भरना जरूरी अवस्थाएँ हैं; तसलिंग पर सूखा आधी पैदावार ले सकता है। जलभराव से बचें, उससे पत्तियाँ कुछ दिनों में पीली हो जाती हैं।",
                "kn": "ಮೆಕ್ಕೆಜೋಳಕ್ಕೆ ವಾರಕ್ಕೆ ಸುಮಾರು 45 ಮಿಮೀ ನೀರು ಬೇಕು. ಮೊಣಕಾಲು ಎತ್ತರ, ಹೂ ಹಂತ ಮತ್ತು ಕಾಳು ತುಂಬುವ ಹಂತ ಮುಖ್ಯ; ಹೂ ಹಂತದಲ್ಲಿ ಒಣಗಿದರೆ ಅರ್ಧ ಇಳುವರಿ ಹೋಗಬಹುದು.",
            },
            "pest": {
                "en": "The main maize pests are fall armyworm, stem borer and shoot fly. Scout the whorl every week, hand-pick early larvae, and use a whorl application of a recommended insecticide only when you find live larvae.",
                "hi": "मक्का में फॉल आर्मीवर्म, तना छेदक और शूट फ्लाई मुख्य हैं। हर सप्ताह पत्ती के भीतर देखें, शुरुआती लार्वा हाथ से निकालें, और जिंदा लार्वा मिलने पर ही सुझाई गई दवा पत्ती के भीतर डालें।",
                "kn": "ಮೆಕ್ಕೆಜೋಳದ ಮುಖ್ಯ ಕೀಟಗಳು ಫಾಲ್ ಆರ್ಮಿವರ್ಮ್, ಕಾಂಡ ಕೊರೆಯುವ ಹುಳು ಮತ್ತು ಚಿಗುರು ನೊಣ. ಪ್ರತಿ ವಾರ ಎಲೆ ಸುತ್ತಿನೊಳಗೆ ನೋಡಿ, ಆರಂಭಿಕ ಮರಿಗಳನ್ನು ಕೈಯಿಂದ ತೆಗೆಯಿರಿ.",
            },
            "sowing": {
                "en": "Sow maize at 8 kg seed per acre, 60 by 20 cm, 4-5 cm deep, after the first good rain in kharif or in late January for rabi. Do not sow deeper than 6 cm, the seedling will fail.",
                "hi": "मक्का प्रति एकड़ 8 किग्रा बीज, 60 गुणा 20 सेमी, 4-5 सेमी गहराई पर बोएँ — खरीफ में अच्छी बारिश के बाद या रबी में जनवरी के अंत में। 6 सेमी से गहरा न बोएँ, पौध निकलना बंद हो जाएगा।",
                "kn": "ಮೆಕ್ಕೆಜೋಳವನ್ನು ಎಕರೆಗೆ 8 ಕೆಜಿ ಬೀಜ, 60 ಗುಣಿಸು 20 ಸೆಂಮೀ, 4-5 ಸೆಂಮೀ ಆಳದಲ್ಲಿ ಬಿತ್ತಿ — ಖಾರಿಫ್‌ನಲ್ಲಿ ಒಳ್ಳೆಯ ಮಳೆಯ ನಂತರ ಅಥವಾ ರಬಿಯಲ್ಲಿ ಜನವರಿ ಕೊನೆಯಲ್ಲಿ.",
            },
            "harvest": {
                "en": "Harvest maize when the husk dries and the black layer forms at the base of the grain, about 90-110 days. Dry cobs in the sun to 13 percent moisture and store them off the floor.",
                "hi": "मक्का तब काटें जब भुट्टे का छिलका सूखे और दाने के तले काली परत बने, लगभग 90-110 दिन में। भुट्टे धूप में 13 प्रतिशत नमी तक सुखाएँ और फर्श से ऊपर रखें।",
                "kn": "ಮೆಕ್ಕೆಜೋಳದ ಸಿಪ್ಪೆ ಒಣಗಿ ಕಾಳಿನ ಬುಡದಲ್ಲಿ ಕಪ್ಪು ಪದರ ಬಂದಾಗ ಕೊಯ್ಯಿರಿ, ಸುಮಾರು 90-110 ದಿನಗಳಲ್ಲಿ. ತೆನೆಗಳನ್ನು ಬಿಸಿಲಿನಲ್ಲಿ 13 ಶೇಕಡಾ ತೇವಾಂಶಕ್ಕೆ ಒಣಗಿಸಿ.",
            },
        },
    },
    "tomato": {
        "name": {"en": "tomato", "hi": "टमाटर", "kn": "ಟೊಮೇಟೊ"},
        "keys": ["tomato", "tamatar", "टमाटर", "ಟೊಮೇಟೊ", "tomoto"],
        "facts": {
            "fertilizer": {
                "en": "Tomato needs steady feeding, not a big single dose. Apply 4 tonnes of compost per acre, 20 kg each of nitrogen, phosphorus and potash as basal, then fertigate or side-dress 5 kg nitrogen every 15 days. Calcium and boron sprays stop fruit cracking and black bottom.",
                "hi": "टमाटर को थोड़ी-थोड़ी नियमित खाद चाहिए, एक बड़ी खुराक नहीं। प्रति एकड़ 4 टन कंपोस्ट, आधार में 20-20 किग्रा नाइट्रोजन-फॉस्फोरस-पोटाश, फिर हर 15 दिन में 5 किग्रा नाइट्रोजन दें। कैल्शियम और बोरॉन छिड़काव फल फटना और नीचे काला धब्बा रोकता है।",
                "kn": "ಟೊಮೇಟೊಗೆ ದೊಡ್ಡ ಒಂದೇ ಪ್ರಮಾಣ ಬೇಡ, ನಿಯಮಿತ ಸಣ್ಣ ಗೊಬ್ಬರ ಬೇಕು. ಎಕರೆಗೆ 4 ಟನ್ ಕಂಪೋಸ್ಟ್, ತಳಪಾಯವಾಗಿ 20-20 ಕೆಜಿ ಸಾರಜನಕ-ರಂಜಕ-ಪೊಟ್ಯಾಷ್, ನಂತರ ಪ್ರತಿ 15 ದಿನಕ್ಕೆ 5 ಕೆಜಿ ಸಾರಜನಕ ನೀಡಿ. ಕ್ಯಾಲ್ಸಿಯಮ್ ಮತ್ತು ಬೋರಾನ್ ಸಿಂಪಡಣೆ ಹಣ್ಣು ಒಡೆಯುವುದನ್ನು ತಡೆಯುತ್ತದೆ.",
            },
            "water": {
                "en": "Water tomato by drip at 4-6 litres per plant a day in summer, less in winter. Keep the soil moist but never wet; uneven watering causes fruit cracking and blossom-end rot.",
                "hi": "गर्मी में टमाटर को ड्रिप से प्रति पौधा रोज 4-6 लीटर पानी दें, सर्दी में कम। मिट्टी नम रखें, गीली नहीं; असमान सिंचाई से फल फटते हैं और नीचे सड़न होती है।",
                "kn": "ಬೇಸಿಗೆಯಲ್ಲಿ ಟೊಮೇಟೊಗೆ ಡ್ರಿಪ್ ಮೂಲಕ ಪ್ರತಿ ಸಸಿಗೆ ದಿನಕ್ಕೆ 4-6 ಲೀಟರ್ ನೀರು ನೀಡಿ, ಚಳಿಗಾಲದಲ್ಲಿ ಕಡಿಮೆ. ಮಣ್ಣನ್ನು ತೇವವಾಗಿ ಇಡಿ, ನೀರಿನಲ್ಲಿ ಮುಳುಗಿಸಬೇಡಿ.",
            },
            "pest": {
                "en": "Tomato's main enemies are early blight, leaf curl virus and fruit borer. Stake the plants, remove infected leaves, use yellow sticky traps for whitefly and a pheromone trap for the borer. Do not save seed from a virus-infected plant.",
                "hi": "टमाटर के मुख्य दुश्मन अगेती झुलसा, पत्ती मरोड़ वायरस और फल छेदक हैं। पौधों को सहारा दें, संक्रमित पत्तियाँ हटाएँ, सफेद मक्खी के लिए पीले चिपचिपे ट्रैप और छेदक के लिए फेरोमोन ट्रैप लगाएँ। वायरस वाले पौधे से बीज न लें।",
                "kn": "ಟೊಮೇಟೊದ ಮುಖ್ಯ ಶತ್ರುಗಳು ಆರಂಭಿಕ ಅಂಗಮಾರಿ, ಎಲೆ ಮುರುಟು ವೈರಸ್ ಮತ್ತು ಹಣ್ಣು ಕೊರೆಯುವ ಹುಳು. ಸಸಿಗಳಿಗೆ ಆಸರೆ ಕೊಡಿ, ರೋಗಿ ಎಲೆ ತೆಗೆಯಿರಿ, ಬಿಳಿ ನೊಣಕ್ಕೆ ಹಳದಿ ಅಂಟು ಬಲೆ ಇಡಿ.",
            },
            "sowing": {
                "en": "Raise tomato seedlings in a nursery for 25-30 days, then transplant at 60 by 45 cm. Use 80-100 g seed per acre. A raised bed with plastic mulch keeps fruit clean and cuts weeding.",
                "hi": "टमाटर की पौध 25-30 दिन नर्सरी में तैयार करें, फिर 60 गुणा 45 सेमी पर रोपें। प्रति एकड़ 80-100 ग्राम बीज लें। ऊँची क्यारी और प्लास्टिक मल्च फल साफ रखते हैं और निराई घटाते हैं।",
                "kn": "ಟೊಮೇಟೊ ಸಸಿಗಳನ್ನು 25-30 ದಿನ ಮಡಿಲಿನಲ್ಲಿ ಬೆಳೆಸಿ, ನಂತರ 60 ಗುಣಿಸು 45 ಸೆಂಮೀ ಅಂತರದಲ್ಲಿ ನಾಟಿ ಮಾಡಿ. ಎಕರೆಗೆ 80-100 ಗ್ರಾಂ ಬೀಜ ಸಾಕು. ಪ್ಲಾಸ್ಟಿಕ್ ಮಲ್ಚ್ ಹಣ್ಣನ್ನು ಸ್ವಚ್ಛವಾಗಿಡುತ್ತದೆ.",
            },
            "harvest": {
                "en": "Pick tomato at the breaker stage for distant markets and fully red for local sale. Harvest early morning, keep fruit in the shade, and never stack more than three crates high.",
                "hi": "दूर बाजार के लिए टमाटर हल्का लाल होने पर और स्थानीय बिक्री के लिए पूरा लाल होने पर तोड़ें। सुबह तोड़ें, फल छाया में रखें और तीन पेटी से ऊँचा ढेर न लगाएँ।",
                "kn": "ದೂರದ ಮಾರುಕಟ್ಟೆಗೆ ಟೊಮೇಟೊವನ್ನು ಸ್ವಲ್ಪ ಕೆಂಪಾದಾಗ, ಸ್ಥಳೀಯ ಮಾರಾಟಕ್ಕೆ ಪೂರ್ಣ ಕೆಂಪಾದಾಗ ಕೊಯ್ಯಿರಿ. ಬೆಳಗ್ಗೆ ಕೊಯ್ದು ನೆರಳಿನಲ್ಲಿ ಇಡಿ.",
            },
        },
    },
    "onion": {
        "name": {"en": "onion", "hi": "प्याज", "kn": "ಈರುಳ್ಳಿ"},
        "keys": ["onion", "pyaz", "pyaj", "kanda", "प्याज", "कांदा", "ಈರುಳ್ಳಿ", "eerulli"],
        "facts": {
            "fertilizer": {
                "en": "Onion needs phosphorus at planting and nitrogen in splits. Give 20 kg each of nitrogen, phosphorus and potash per acre as basal, then 10 kg nitrogen at 30 days and again at 45 days. Stop nitrogen 45 days before harvest so bulbs store well.",
                "hi": "प्याज को रोपाई पर फॉस्फोरस और बँटवारे में नाइट्रोजन चाहिए। प्रति एकड़ 20-20 किग्रा नाइट्रोजन-फॉस्फोरस-पोटाश आधार में दें, फिर 30 और 45 दिन पर 10 किग्रा नाइट्रोजन। कटाई से 45 दिन पहले नाइट्रोजन बंद करें ताकि कंद अच्छे रहें।",
                "kn": "ಈರುಳ್ಳಿಗೆ ನಾಟಿಯಲ್ಲಿ ರಂಜಕ ಮತ್ತು ಹಂತ ಹಂತದಲ್ಲಿ ಸಾರಜನಕ ಬೇಕು. ಎಕರೆಗೆ 20-20 ಕೆಜಿ ಸಾರಜನಕ-ರಂಜಕ-ಪೊಟ್ಯಾಷ್ ತಳಪಾಯವಾಗಿ ನೀಡಿ, ನಂತರ 30 ಮತ್ತು 45 ದಿನಗಳಲ್ಲಿ 10 ಕೆಜಿ ಸಾರಜನಕ. ಕೊಯ್ಲಿಗೆ 45 ದಿನ ಮೊದಲು ಸಾರಜನಕ ನಿಲ್ಲಿಸಿ.",
            },
            "water": {
                "en": "Onion is shallow rooted, so give light and frequent irrigation. Keep the top 10 cm moist, but stop water 15 days before harvest and pull the bulbs with the tops on to cure them.",
                "hi": "प्याज की जड़ें ऊपर रहती हैं, इसलिए हल्की और बार-बार सिंचाई करें। ऊपरी 10 सेमी नम रखें, पर कटाई से 15 दिन पहले पानी बंद करें और पत्तों सहित कंद निकालकर सुखाएँ।",
                "kn": "ಈರುಳ್ಳಿಯ ಬೇರು ಆಳವಿಲ್ಲ, ಆದ್ದರಿಂದ ಸಣ್ಣ ಪ್ರಮಾಣದಲ್ಲಿ ಆಗಾಗ ನೀರು ನೀಡಿ. ಮೇಲಿನ 10 ಸೆಂಮೀ ತೇವವಾಗಿಡಿ, ಆದರೆ ಕೊಯ್ಲಿಗೆ 15 ದಿನ ಮೊದಲು ನೀರು ನಿಲ್ಲಿಸಿ.",
            },
            "pest": {
                "en": "Onion suffers from thrips and purple blotch. Thrips hide in the leaf folds, so spray in the evening with a sticker. Rotate crops and never plant onion in the same bed twice.",
                "hi": "प्याज में थ्रिप्स और बैंगनी धब्बा रोग आता है। थ्रिप्स पत्ती की परतों में छिपते हैं, इसलिए शाम को स्टिकर के साथ छिड़कें। फसल बदलें और एक ही क्यारी में दोबारा प्याज न लगाएँ।",
                "kn": "ಈರುಳ್ಳಿಯಲ್ಲಿ ಥ್ರಿಪ್ಸ್ ಮತ್ತು ನೇರಳೆ ಚುಕ್ಕೆ ರೋಗ ಬರುತ್ತದೆ. ಥ್ರಿಪ್ಸ್ ಎಲೆ ಸುರುಳಿಯಲ್ಲಿ ಅಡಗುತ್ತವೆ, ಆದ್ದರಿಂದ ಸಂಜೆ ಸಿಂಪಡಿಸಿ. ಒಂದೇ ಮಡಿಯಲ್ಲಿ ಮತ್ತೆ ಈರುಳ್ಳಿ ಬೆಳೆಯಬೇಡಿ.",
            },
            "sowing": {
                "en": "Transplant onion seedlings at 45-50 days, 15 by 10 cm apart, on raised beds. For kharif use 3-4 kg seed per acre, for rabi 2.5-3 kg. A short-day variety suits the south, a long-day variety suits the north.",
                "hi": "प्याज की पौध 45-50 दिन पर 15 गुणा 10 सेमी दूरी पर ऊँची क्यारी में रोपें। खरीफ के लिए प्रति एकड़ 3-4 किग्रा बीज, रबी के लिए 2.5-3 किग्रा। दक्षिण में छोटे दिन की किस्म, उत्तर में लंबे दिन की किस्म ठीक है।",
                "kn": "ಈರುಳ್ಳಿ ಸಸಿಗಳನ್ನು 45-50 ದಿನಗಳಲ್ಲಿ 15 ಗುಣಿಸು 10 ಸೆಂಮೀ ಅಂತರದಲ್ಲಿ ಎತ್ತರದ ಮಡಿಯಲ್ಲಿ ನಾಟಿ ಮಾಡಿ. ಖಾರಿಫ್‌ಗೆ ಎಕರೆಗೆ 3-4 ಕೆಜಿ ಬೀಜ, ರಬಿಗೆ 2.5-3 ಕೆಜಿ.",
            },
            "harvest": {
                "en": "Harvest onion when half the tops fall over and the neck dries, about 100-120 days. Cure the bulbs in the shade for 10 days, then store them in a ventilated room, never in a closed sack.",
                "hi": "प्याज तब निकालें जब आधी पत्तियाँ गिर जाएँ और गर्दन सूखे, लगभग 100-120 दिन में। कंद 10 दिन छाया में सुखाएँ, फिर हवादार कमरे में रखें, बंद बोरे में कभी नहीं।",
                "kn": "ಅರ್ಧ ಎಲೆ ಬಿದ್ದು ಕುತ್ತಿಗೆ ಒಣಗಿದಾಗ ಈರುಳ್ಳಿ ಕೊಯ್ಯಿರಿ, ಸುಮಾರು 100-120 ದಿನಗಳಲ್ಲಿ. ಕಂದುಗಳನ್ನು 10 ದಿನ ನೆರಳಿನಲ್ಲಿ ಒಣಗಿಸಿ, ಗಾಳಿ ಇರುವ ಕೋಣೆಯಲ್ಲಿ ಇಡಿ.",
            },
        },
    },
    "chilli": {
        "name": {"en": "chilli", "hi": "मिर्च", "kn": "ಮೆಣಸಿನಕಾಯಿ"},
        "keys": ["chilli", "chili", "mirchi", "mirch", "मिर्च", "मिर्ची", "ಮೆಣಸಿನಕಾಯಿ", "menasinakayi"],
        "facts": {
            "fertilizer": {
                "en": "Chilli needs a balanced basal dose and frequent small top dressings. Give 24 kg nitrogen, 24 kg phosphorus and 12 kg potash per acre at transplanting, then 8 kg nitrogen every 20 days. A calcium nitrate spray at flowering reduces flower drop.",
                "hi": "मिर्च को संतुलित आधार खुराक और बार-बार थोड़ी टॉप ड्रेसिंग चाहिए। रोपाई पर प्रति एकड़ 24 किग्रा नाइट्रोजन, 24 किग्रा फॉस्फोरस और 12 किग्रा पोटाश दें, फिर हर 20 दिन में 8 किग्रा नाइट्रोजन। फूल पर कैल्शियम नाइट्रेट छिड़काव फूल गिरना घटाता है।",
                "kn": "ಮೆಣಸಿನಕಾಯಿಗೆ ಸಮತೋಲಿತ ತಳಪಾಯ ಮತ್ತು ಆಗಾಗ ಸಣ್ಣ ಮೇಲ್ಗೊಬ್ಬರ ಬೇಕು. ನಾಟಿಯಲ್ಲಿ ಎಕರೆಗೆ 24 ಕೆಜಿ ಸಾರಜನಕ, 24 ಕೆಜಿ ರಂಜಕ, 12 ಕೆಜಿ ಪೊಟ್ಯಾಷ್ ನೀಡಿ, ನಂತರ ಪ್ರತಿ 20 ದಿನಕ್ಕೆ 8 ಕೆಜಿ ಸಾರಜನಕ.",
            },
            "water": {
                "en": "Chilli hates standing water. Irrigate every 5-7 days by furrow or drip at 4 litres per plant, and drain at once after rain. Water stress at flowering drops flowers; too much water rots the roots.",
                "hi": "मिर्च खड़ा पानी सहन नहीं करती। हर 5-7 दिन में नाली या ड्रिप से प्रति पौधा 4 लीटर पानी दें और बारिश के बाद तुरंत निकास करें। फूल के समय सूखा फूल गिराता है; अधिक पानी जड़ गलाता है।",
                "kn": "ಮೆಣಸಿನಕಾಯಿಗೆ ನಿಂತ ನೀರು ಸಹಿಸುವುದಿಲ್ಲ. ಪ್ರತಿ 5-7 ದಿನಕ್ಕೆ ಡ್ರಿಪ್ ಮೂಲಕ ಪ್ರತಿ ಸಸಿಗೆ 4 ಲೀಟರ್ ನೀರು ನೀಡಿ, ಮಳೆ ನಂತರ ತಕ್ಷಣ ನೀರು ಹೊರಹಾಕಿ.",
            },
            "pest": {
                "en": "Chilli's worst problems are thrips, mites and leaf curl. Check the underside of young leaves weekly with a hand lens, use blue and yellow sticky traps, and spray miticide only when you see live mites.",
                "hi": "मिर्च की बड़ी समस्याएँ थ्रिप्स, माइट और पत्ती मरोड़ हैं। हर सप्ताह नई पत्तियों के नीचे लेंस से देखें, नीले-पीले चिपचिपे ट्रैप लगाएँ, और जिंदा माइट दिखने पर ही दवा छिड़कें।",
                "kn": "ಮೆಣಸಿನಕಾಯಿಯ ದೊಡ್ಡ ಸಮಸ್ಯೆಗಳು ಥ್ರಿಪ್ಸ್, ನುಣ್ಣನೆಯ ಹುಳು ಮತ್ತು ಎಲೆ ಮುರುಟು. ಪ್ರತಿ ವಾರ ಎಳೆ ಎಲೆಗಳ ಕೆಳಗೆ ನೋಡಿ, ನೀಲಿ-ಹಳದಿ ಅಂಟು ಬಲೆ ಇಡಿ.",
            },
            "sowing": {
                "en": "Raise chilli seedlings for 30-35 days and transplant at 60 by 45 cm, 80 g seed per acre. Plant on raised beds with mulch, and put a border row of maize to trap thrips.",
                "hi": "मिर्च की पौध 30-35 दिन तैयार करें और 60 गुणा 45 सेमी पर रोपें, प्रति एकड़ 80 ग्राम बीज। ऊँची क्यारी में मल्च के साथ लगाएँ और थ्रिप्स रोकने के लिए चारों ओर मक्का की कतार लगाएँ।",
                "kn": "ಮೆಣಸಿನಕಾಯಿ ಸಸಿಗಳನ್ನು 30-35 ದಿನ ಬೆಳೆಸಿ, 60 ಗುಣಿಸು 45 ಸೆಂಮೀ ಅಂತರದಲ್ಲಿ ನಾಟಿ ಮಾಡಿ, ಎಕರೆಗೆ 80 ಗ್ರಾಂ ಬೀಜ. ಸುತ್ತ ಮೆಕ್ಕೆಜೋಳದ ಸಾಲು ಇಡಿ.",
            },
            "harvest": {
                "en": "Pick green chilli every 5-7 days, and leave red chilli on the plant until it is fully coloured. Dry red chilli in the shade for two days, then in the sun, so the colour does not fade.",
                "hi": "हरी मिर्च हर 5-7 दिन तोड़ें, और लाल मिर्च को पौधे पर पूरा रंग आने तक छोड़ें। लाल मिर्च दो दिन छाया में और फिर धूप में सुखाएँ, ताकि रंग फीका न पड़े।",
                "kn": "ಹಸಿರು ಮೆಣಸಿನಕಾಯಿಯನ್ನು ಪ್ರತಿ 5-7 ದಿನಕ್ಕೆ ಕೊಯ್ಯಿರಿ, ಕೆಂಪು ಮೆಣಸನ್ನು ಸಂಪೂರ್ಣ ಬಣ್ಣ ಬರುವವರೆಗೆ ಗಿಡದಲ್ಲಿ ಬಿಡಿ. ಎರಡು ದಿನ ನೆರಳಿನಲ್ಲಿ, ನಂತರ ಬಿಸಿಲಿನಲ್ಲಿ ಒಣಗಿಸಿ.",
            },
        },
    },
    "sugarcane": {
        "name": {"en": "sugarcane", "hi": "गन्ना", "kn": "ಕಬ್ಬು"},
        "keys": ["sugarcane", "ganna", "ganna", "गन्ना", "कब्बु", "ಕಬ್ಬು", "kabbu"],
        "facts": {
            "fertilizer": {
                "en": "Sugarcane is a long crop and needs about 100 kg nitrogen per acre in three doses, plus 40 kg phosphorus and 40 kg potash at planting. Trash mulching between rows returns potash and keeps moisture.",
                "hi": "गन्ना लंबी फसल है और प्रति एकड़ लगभग 100 किग्रा नाइट्रोजन तीन बार में चाहिए, साथ में बुवाई पर 40 किग्रा फॉस्फोरस और 40 किग्रा पोटाश। कतारों के बीच पत्ती की मल्चिंग पोटाश लौटाती है और नमी रखती है।",
                "kn": "ಕಬ್ಬು ದೀರ್ಘ ಬೆಳೆ, ಎಕರೆಗೆ ಸುಮಾರು 100 ಕೆಜಿ ಸಾರಜನಕ ಮೂರು ಹಂತಗಳಲ್ಲಿ ಬೇಕು, ಜೊತೆಗೆ ನಾಟಿಯಲ್ಲಿ 40 ಕೆಜಿ ರಂಜಕ ಮತ್ತು 40 ಕೆಜಿ ಪೊಟ್ಯಾಷ್. ಸಾಲುಗಳ ನಡುವೆ ಎಲೆ ಮಲ್ಚ್ ಮಾಡಿ.",
            },
            "water": {
                "en": "Sugarcane needs about 2000 mm of water in a year. Irrigate every 7-10 days in summer and 12-15 days in winter; the formative and grand growth stages are critical. Drip with fertigation saves about 40 percent water.",
                "hi": "गन्ने को साल में लगभग 2000 मिमी पानी चाहिए। गर्मी में हर 7-10 दिन और सर्दी में 12-15 दिन में सिंचाई करें; शुरुआती और तेज वृद्धि अवस्था जरूरी है। ड्रिप और फर्टिगेशन लगभग 40 प्रतिशत पानी बचाते हैं।",
                "kn": "ಕಬ್ಬಿಗೆ ವರ್ಷಕ್ಕೆ ಸುಮಾರು 2000 ಮಿಮೀ ನೀರು ಬೇಕು. ಬೇಸಿಗೆಯಲ್ಲಿ ಪ್ರತಿ 7-10 ದಿನಕ್ಕೆ, ಚಳಿಗಾಲದಲ್ಲಿ 12-15 ದಿನಕ್ಕೆ ನೀರು ಹಾಕಿ. ಡ್ರಿಪ್ ಮತ್ತು ಫರ್ಟಿಗೇಶನ್ ಸುಮಾರು 40 ಶೇಕಡಾ ನೀರು ಉಳಿಸುತ್ತದೆ.",
            },
            "pest": {
                "en": "Sugarcane suffers from early shoot borer, top borer and woolly aphid. Remove affected shoots, avoid ratoon of a heavily infested field, and release Trichogramma cards where the borer is a known problem.",
                "hi": "गन्ने में अगेती तना छेदक, ऊपरी छेदक और ऊनी माहू लगते हैं। प्रभावित अंकुर हटाएँ, अधिक प्रभावित खेत की पेड़ी न रखें, और छेदक की समस्या में ट्राइकोग्रामा कार्ड छोड़ें।",
                "kn": "ಕಬ್ಬಿನಲ್ಲಿ ಆರಂಭಿಕ ಕಾಂಡ ಕೊರೆಯುವ ಹುಳು, ಮೇಲ್ಭಾಗದ ಕೊರೆಯುವ ಹುಳು ಮತ್ತು ಉಣ್ಣಿ ಹುಳು ಬರುತ್ತವೆ. ಬಾಧಿತ ಚಿಗುರುಗಳನ್ನು ತೆಗೆಯಿರಿ, ಹೆಚ್ಚು ಬಾಧಿತ ಹೊಲದ ಪೆಡಿಯನ್ನು ಇಡಬೇಡಿ.",
            },
            "sowing": {
                "en": "Plant sugarcane setts with two or three buds in October to November or February to March, 3-bud setts end to end in 90 cm rows. Use 12,000 to 15,000 setts per acre and treat them with a fungicide before planting.",
                "hi": "गन्ने की दो-तीन आँखों वाली कलम अक्टूबर-नवंबर या फरवरी-मार्च में 90 सेमी कतारों में सिरे से सिरा जोड़कर लगाएँ। प्रति एकड़ 12,000 से 15,000 कलम लें और लगाने से पहले फफूंदनाशक से उपचार करें।",
                "kn": "ಎರಡು-ಮೂರು ಮೊಗ್ಗಿನ ಕಬ್ಬಿನ ತುಂಡುಗಳನ್ನು ಅಕ್ಟೋಬರ್-ನವೆಂಬರ್ ಅಥವಾ ಫೆಬ್ರವರಿ-ಮಾರ್ಚ್‌ನಲ್ಲಿ 90 ಸೆಂಮೀ ಸಾಲಿನಲ್ಲಿ ನಾಟಿ ಮಾಡಿ. ಎಕರೆಗೆ 12,000 ರಿಂದ 15,000 ತುಂಡು ಬೇಕು.",
            },
            "harvest": {
                "en": "Harvest sugarcane at 10-12 months when brix reads above 18 percent and the lower leaves dry. Cut close to the ground, remove the trash and send it to the mill within 24 hours to keep the sugar recovery.",
                "hi": "गन्ना 10-12 महीने पर काटें जब ब्रिक्स 18 प्रतिशत से ऊपर हो और नीचे की पत्तियाँ सूख जाएँ। जमीन के पास काटें, कचरा हटाएँ और शुगर रिकवरी बचाने के लिए 24 घंटे में मिल भेजें।",
                "kn": "ಕಬ್ಬನ್ನು 10-12 ತಿಂಗಳಲ್ಲಿ ಬ್ರಿಕ್ಸ್ 18 ಶೇಕಡಾ ಮೀರಿದಾಗ ಮತ್ತು ಕೆಳಗಿನ ಎಲೆ ಒಣಗಿದಾಗ ಕೊಯ್ಯಿರಿ. ನೆಲಕ್ಕೆ ಹತ್ತಿರ ಕತ್ತರಿಸಿ, 24 ಗಂಟೆಯೊಳಗೆ ಮಿಲ್ಲಿಗೆ ಕಳುಹಿಸಿ.",
            },
        },
    },
}

# Alias words for a crop that may appear in another language's script.
_CROP_EXTRA_KEYS: Dict[str, List[str]] = {
    "wheat": ["wheat", "गेहूँ"],
    "rice": ["paddy", "धान"],
    "cotton": ["cotton", "कपास"],
    "maize": ["maize", "मक्का"],
    "tomato": ["tomato", "टमाटर"],
    "onion": ["onion", "प्याज"],
    "chilli": ["chilli", "मिर्च"],
    "sugarcane": ["sugarcane", "गन्ना"],
}

# ---------------------------------------------------------------------------
# Intents.  Each intent maps to a crop fact key and carries general guidance.
# ---------------------------------------------------------------------------

INTENTS: List[dict] = [
    {
        "id": "fertilizer",
        "fact": "fertilizer",
        "keys": ["fertilizer", "fertiliser", "khad", "khaad", "urea", "dap", "npk", "potash", "phosphate",
                 "nitrogen", "phosphorus", "nutrient", "dose", "manure", "compost", "top dressing",
                 "खाद", "उर्वरक", "यूरिया", "गोबर", "गोबर खाद", "गೊಬ್ಬರ", "ಗೊಬ್ಬರ", "ಯೂರಿಯಾ", "ರಸಗೊಬ್ಬರ",
                 "पोटाश", "डीएपी"],
        "template": {
            "en": "Keep the total dose in line with your soil test, and split nitrogen into two or three parts rather than one heavy dose. Balanced feeding gives more than extra urea alone.",
            "hi": "कुल खुराक मिट्टी जांच के अनुसार रखें और नाइट्रोजन को एक भारी खुराक की जगह दो-तीन हिस्सों में बाँटें। संतुलित खाद सिर्फ अधिक यूरिया से बेहतर है।",
            "kn": "ಒಟ್ಟು ಪ್ರಮಾಣವನ್ನು ಮಣ್ಣಿನ ಪರೀಕ್ಷೆಗೆ ಅನುಗುಣವಾಗಿ ಇಡಿ ಮತ್ತು ಸಾರಜನಕವನ್ನು ಒಂದೇ ದೊಡ್ಡ ಪ್ರಮಾಣದ ಬದಲು ಎರಡು-ಮೂರು ಭಾಗಗಳಲ್ಲಿ ಹಂಚಿ.",
        },
        "tips": {
            "en": ["Apply fertiliser when the soil is moist, never on dry soil in full sun.",
                   "Keep a small strip without extra fertiliser to compare the effect."],
            "hi": ["खाद तब डालें जब मिट्टी नम हो, सूखी मिट्टी में तेज धूप में कभी नहीं।",
                   "तुलना के लिए एक छोटी पट्टी बिना अतिरिक्त खाद रखें।"],
            "kn": ["ಮಣ್ಣು ತೇವವಾಗಿರುವಾಗ ಗೊಬ್ಬರ ಹಾಕಿ, ಒಣ ಮಣ್ಣಿನಲ್ಲಿ ಬಿಸಿಲಿನಲ್ಲಿ ಹಾಕಬೇಡಿ.",
                   "ಫಲಿತಾಂಶ ಹೋಲಿಸಲು ಸಣ್ಣ ಪಟ್ಟಿಯನ್ನು ಹೆಚ್ಚುವರಿ ಗೊಬ್ಬರ ಇಲ್ಲದೆ ಬಿಡಿ."],
        },
        "followup": {
            "en": "Do you have your soil test values, and what is the crop stage now?",
            "hi": "आपके पास मिट्टी जांच के मान हैं? अभी फसल किस अवस्था में है?",
            "kn": "ನಿಮ್ಮ ಬಳಿ ಮಣ್ಣಿನ ಪರೀಕ್ಷೆ ಮೌಲ್ಯಗಳಿವೆಯೇ? ಈಗ ಬೆಳೆ ಯಾವ ಹಂತದಲ್ಲಿದೆ?",
        },
        "categories": ["fertilizers", "organic"],
    },
    {
        "id": "irrigation",
        "fact": "water",
        "keys": ["water", "irrigation", "irrigate", "drip", "sprinkler", "watering", "pani", "sinchai",
                 "moisture", "dry", "drought", "flood", "canal", "borewell", "pump",
                 "पानी", "सिंचाई", "ड्रिप", "नमी", "ಸಿಂಚನ", "ನೀರು", "ನೀರಾವರಿ", "ಹನಿ"],
        "template": {
            "en": "Water by need, not by habit: push a finger into the soil, and irrigate only when the top 5-8 cm is dry. Early morning is the best time, and drip always beats flood irrigation.",
            "hi": "पानी जरूरत से दें, आदत से नहीं: मिट्टी में उँगली डालकर देखें, ऊपरी 5-8 सेमी सूखने पर ही सिंचाई करें। सुबह का समय सबसे अच्छा है और ड्रिप बाढ़ सिंचाई से हमेशा बेहतर है।",
            "kn": "ಅಗತ್ಯಕ್ಕೆ ತಕ್ಕಂತೆ ನೀರು ಕೊಡಿ, ಅಭ್ಯಾಸದಂತೆ ಅಲ್ಲ: ಮಣ್ಣಿನಲ್ಲಿ ಬೆರಳು ಇಳಿಸಿ, ಮೇಲಿನ 5-8 ಸೆಂಮೀ ಒಣಗಿದಾಗ ಮಾತ್ರ ನೀರು ಹಾಕಿ. ಬೆಳಗ್ಗೆ ಉತ್ತಮ ಸಮಯ, ಡ್ರಿಪ್ ಯಾವಾಗಲೂ ಉತ್ತಮ.",
        },
        "tips": {
            "en": ["Mulch the soil surface to cut evaporation by about a third.",
                   "Do not irrigate right after heavy rain; check the sub-soil first."],
            "hi": ["मिट्टी की सतह पर मल्च डालें, इससे वाष्पीकरण लगभग एक तिहाई घटता है।",
                   "तेज बारिश के तुरंत बाद सिंचाई न करें; पहले नीचे की मिट्टी देखें।"],
            "kn": ["ಮಣ್ಣಿನ ಮೇಲ್ಮೈಗೆ ಮಲ್ಚ್ ಹಾಕಿ, ಆವಿಯಾಗುವಿಕೆ ಸುಮಾರು ಮೂರನೇ ಒಂದು ಭಾಗ ಕಡಿಮೆಯಾಗುತ್ತದೆ.",
                   "ಭಾರೀ ಮಳೆಯ ನಂತರ ತಕ್ಷಣ ನೀರು ಹಾಕಬೇಡಿ; ಮೊದಲು ಒಳ ಮಣ್ಣನ್ನು ನೋಡಿ."],
        },
        "followup": {
            "en": "What is your water source and soil type — so I can suggest an interval in days?",
            "hi": "आपका पानी का स्रोत और मिट्टी का प्रकार क्या है — ताकि मैं दिनों में अंतराल बता सकूँ?",
            "kn": "ನಿಮ್ಮ ನೀರಿನ ಮೂಲ ಮತ್ತು ಮಣ್ಣಿನ ಪ್ರಕಾರ ಏನು — ದಿನಗಳ ಅಂತರ ಸೂಚಿಸಲು?",
        },
        "categories": ["tools", "organic"],
    },
    {
        "id": "pest",
        "fact": "pest",
        "keys": ["pest", "insect", "bug", "worm", "borer", "bollworm", "aphid", "thrips", "whitefly", "mite",
                 "caterpillar", "larva", "termite", "hopper", "keeda", "keede", "keet", "sundi",
                 "curl", "curling", "curled", "flower drop", "holes", "bore", "sucking",
                 "कीट", "कीड़ा", "इल्ली", "सुंडी", "दीमक", "कीಟ", "ಕೀಟ", "ಹುಳು", "ರೋಗ"],
        "template": {
            "en": "First identify the pest, then act. Look at the underside of leaves in the early morning, count what you find, and use a physical or biological step before a chemical one. Spray in the evening to protect bees.",
            "hi": "पहले कीट पहचानें, फिर कार्रवाई करें। सुबह पत्तियों के नीचे देखें, गिनें, और रसायन से पहले भौतिक या जैविक उपाय करें। मधुमक्खियों को बचाने के लिए शाम को छिड़कें।",
            "kn": "ಮೊದಲು ಕೀಟವನ್ನು ಗುರುತಿಸಿ, ನಂತರ ಕ್ರಮ ತೆಗೆದುಕೊಳ್ಳಿ. ಬೆಳಗ್ಗೆ ಎಲೆಗಳ ಕೆಳಗೆ ನೋಡಿ, ಎಣಿಸಿ, ರಾಸಾಯನಿಕಕ್ಕೆ ಮೊದಲು ಭೌತಿಕ ಅಥವಾ ಜೈವಿಕ ಕ್ರಮ ಮಾಡಿ. ಜೇನುಗಳನ್ನು ರಕ್ಷಿಸಲು ಸಂಜೆ ಸಿಂಪಡಿಸಿ.",
        },
        "tips": {
            "en": ["Use one chemical group only twice in a season to slow resistance.",
                   "Keep a photo of the insect or damage to show your local officer."],
            "hi": ["एक सीजन में एक ही रसायन समूह का दो बार से अधिक उपयोग न करें।",
                   "कीट या नुकसान की फोटो रखें, स्थानीय अधिकारी को दिखाने के लिए।"],
            "kn": ["ಒಂದು ಹಂಗಾಮಿನಲ್ಲಿ ಒಂದೇ ರಾಸಾಯನಿಕ ಗುಂಪನ್ನು ಎರಡು ಬಾರಿಗಿಂತ ಹೆಚ್ಚು ಬಳಸಬೇಡಿ.",
                   "ಕೀಟ ಅಥವಾ ಹಾನಿಯ ಫೋಟೋ ಇಟ್ಟುಕೊಳ್ಳಿ, ಸ್ಥಳೀಯ ಅಧಿಕಾರಿಗೆ ತೋರಿಸಲು."],
        },
        "followup": {
            "en": "Can you tell me the colour and size of the insect, and which part of the plant is damaged?",
            "hi": "कीट का रंग और आकार बता सकते हैं, और पौधे का कौन सा हिस्सा खराब है?",
            "kn": "ಕೀಟದ ಬಣ್ಣ ಮತ್ತು ಗಾತ್ರ ಹೇಳಬಹುದೇ, ಮತ್ತು ಸಸ್ಯದ ಯಾವ ಭಾಗ ಹಾನಿಯಾಗಿದೆ?",
        },
        "categories": ["protection"],
    },
    {
        "id": "disease",
        "fact": "pest",
        "keys": ["disease", "fungus", "fungal", "blight", "rust", "wilt", "rot", "spot", "mildew", "virus",
                 "yellow leaves", "yellowing", "leaf curl", "dying", "wilt", "spots", "patch",
                 "powder", "sukha", "rog", "bimari", "बीमारी", "रोग", "फफूंद",
                 "झुलसा", "मरोड़", "ರೋಗ", "ಬೂಜು", "ಹಳದಿ"],
        "template": {
            "en": "Most crop diseases come from seed, soil or standing water. Correct watering, remove infected leaves, and rotate the crop. Use a fungicide only after you confirm the disease, because the wrong product wastes money.",
            "hi": "अधिकांश रोग बीज, मिट्टी या खड़े पानी से आते हैं। सिंचाई सुधारें, संक्रमित पत्तियाँ हटाएँ और फसल बदलें। रोग की पुष्टि के बाद ही फफूंदनाशक लगाएँ, गलत दवा पैसा बर्बाद करती है।",
            "kn": "ಹೆಚ್ಚಿನ ರೋಗಗಳು ಬೀಜ, ಮಣ್ಣು ಅಥವಾ ನಿಂತ ನೀರಿನಿಂದ ಬರುತ್ತವೆ. ನೀರಾವರಿ ಸರಿಪಡಿಸಿ, ರೋಗಿ ಎಲೆ ತೆಗೆಯಿರಿ, ಬೆಳೆ ಬದಲಿಸಿ. ರೋಗ ಖಚಿತವಾದ ನಂತರವೇ ಶಿಲೀಂಧ್ರನಾಶಕ ಬಳಸಿ.",
        },
        "tips": {
            "en": ["Never move from a wet infected row to a healthy row without washing tools.",
                   "Burn or bury infected plant waste away from the field."],
            "hi": ["गीली संक्रमित कतार से साफ कतार में जाने से पहले औजार धोएँ।",
                   "संक्रमित पौधे का कचरा खेत से दूर जलाएँ या दबाएँ।"],
            "kn": ["ಆರ್ದ್ರ ಬಾಧಿತ ಸಾಲಿನಿಂದ ಆರೋಗ್ಯಕರ ಸಾಲಿಗೆ ಹೋಗುವ ಮೊದಲು ಉಪಕರಣ ತೊಳೆಯಿರಿ.",
                   "ಬಾಧಿತ ಸಸ್ಯ ತ್ಯಾಜ್ಯವನ್ನು ಹೊಲದಿಂದ ದೂರ ಸುಡಿ ಅಥವಾ ಹುಗಿಯಿರಿ."],
        },
        "followup": {
            "en": "What do the spots or dried patches look like, and when did they start?",
            "hi": "धब्बे या सूखे हिस्से कैसे दिखते हैं, और कब शुरू हुए?",
            "kn": "ಚುಕ್ಕೆಗಳು ಅಥವಾ ಒಣಗಿದ ಭಾಗ ಹೇಗೆ ಕಾಣುತ್ತವೆ, ಯಾವಾಗ ಆರಂಭವಾಯಿತು?",
        },
        "categories": ["protection"],
    },
    {
        "id": "sowing",
        "fact": "sowing",
        "keys": ["sow", "sowing", "seed", "seed rate", "plant", "planting", "transplant", "kharif", "rabi",
                 "zaid", "season", "time to sow", "right time", "grow", "cultivation", "spacing",
                 "बुवाई", "बीज", "रोपाई", "मौसम", "ಖಾರಿಫ್", "ಬೀಜ", "ಬಿತ್ತನೆ", "ನಾಟಿ"],
        "template": {
            "en": "Seed rate, spacing and depth decide half the stand. Use certified seed, treat it before sowing, and keep the soil moist at sowing but not wet. Thin the extra plants at 15 days to keep the spacing.",
            "hi": "बीज दर, दूरी और गहराई आधी फसल तय करते हैं। प्रमाणित बीज लें, बुवाई से पहले उपचार करें, और बुवाई पर मिट्टी नम रखें, गीली नहीं। 15 दिन पर अतिरिक्त पौध निकालकर दूरी बनाए रखें।",
            "kn": "ಬೀಜ ಪ್ರಮಾಣ, ಅಂತರ ಮತ್ತು ಆಳ ಅರ್ಧ ಬೆಳೆಯನ್ನು ನಿರ್ಧರಿಸುತ್ತವೆ. ಪ್ರಮಾಣೀಕೃತ ಬೀಜ ಬಳಸಿ, ಬಿತ್ತನೆಗೆ ಮೊದಲು ಚಿಕಿತ್ಸೆ ಮಾಡಿ, ಮಣ್ಣನ್ನು ತೇವವಾಗಿ ಇಡಿ.",
        },
        "tips": {
            "en": ["Sow when the soil is warm enough for fast germination.",
                   "Keep a germination test: 100 seeds in wet cloth, count after 5 days."],
            "hi": ["बुवाई तब करें जब मिट्टी जल्दी अंकुरण के लिए पर्याप्त गर्म हो।",
                   "अंकुरण जांच करें: गीले कपड़े में 100 बीज, 5 दिन बाद गिनें।"],
            "kn": ["ಬೇಗ ಮೊಳಕೆಯಾಗಲು ಮಣ್ಣು ಸಾಕಷ್ಟು ಬೆಚ್ಚಗಿರುವಾಗ ಬಿತ್ತಿ.",
                   "ಮೊಳಕೆ ಪರೀಕ್ಷೆ ಮಾಡಿ: ಆರ್ದ್ರ ಬಟ್ಟೆಯಲ್ಲಿ 100 ಬೀಜ, 5 ದಿನಗಳ ನಂತರ ಎಣಿಸಿ."],
        },
        "followup": {
            "en": "Which season are you planning, and is your field irrigated or rain-fed?",
            "hi": "आप कौन सा मौसम सोच रहे हैं, और खेत सिंचित है या बारानी?",
            "kn": "ಯಾವ ಹಂಗಾಮಿನಲ್ಲಿ ಬೆಳೆಯುತ್ತೀರಿ, ಮತ್ತು ಹೊಲಕ್ಕೆ ನೀರಾವರಿ ಇದೆಯೇ?",
        },
        "categories": ["seeds"],
    },
    {
        "id": "harvest",
        "fact": "harvest",
        "keys": ["harvest", "harvesting", "maturity", "yield", "storage", "store", "drying", "dry grain",
                 "कटाई", "पैदावार", "भंडारण", "ಬೆಳೆ ಕೊಯ್ಲು", "ಇಳುವರಿ", "ಸಂಗ್ರಹ"],
        "template": {
            "en": "Harvest at the right stage, dry it properly, and you keep both weight and price. Store grain below 12-14 percent moisture in a dry, ventilated room, off the floor and away from the wall.",
            "hi": "सही अवस्था पर कटाई करें, ठीक सुखाएँ, तो वजन और भाव दोनों बचते हैं। अनाज 12-14 प्रतिशत से कम नमी में सूखी, हवादार जगह पर फर्श और दीवार से दूर रखें।",
            "kn": "ಸರಿಯಾದ ಹಂತದಲ್ಲಿ ಕೊಯ್ದು ಚೆನ್ನಾಗಿ ಒಣಗಿಸಿದರೆ ತೂಕ ಮತ್ತು ಬೆಲೆ ಎರಡೂ ಉಳಿಯುತ್ತವೆ. ಧಾನ್ಯವನ್ನು 12-14 ಶೇಕಡಾಕ್ಕಿಂತ ಕಡಿಮೆ ತೇವಾಂಶದಲ್ಲಿ ಒಣ, ಗಾಳಿ ಇರುವ ಕೋಣೆಯಲ್ಲಿ ಇಡಿ.",
        },
        "tips": {
            "en": ["Check the moisture by biting a grain: it must crack, not flatten.",
                   "Clean and grade before sale; graded lots get a better price."],
            "hi": ["दाना चबाकर नमी जाँचें: वह चटके, चपटा न हो।",
                   "बिक्री से पहले सफाई और ग्रेडिंग करें; अलग किया माल बेहतर भाव देता है।"],
            "kn": ["ಕಾಳನ್ನು ಕಚ್ಚಿ ತೇವಾಂಶ ಪರೀಕ್ಷಿಸಿ: ಅದು ಒಡೆಯಬೇಕು, ಚಪ್ಪಟೆಯಾಗಬಾರದು.",
                   "ಮಾರಾಟಕ್ಕೆ ಮೊದಲು ಸ್ವಚ್ಛಗೊಳಿಸಿ ಮತ್ತು ಗ್ರೇಡ್ ಮಾಡಿ; ಉತ್ತಮ ಬೆಲೆ ಸಿಗುತ್ತದೆ."],
        },
        "followup": {
            "en": "Do you plan to sell at the mandi or store for a better rate later?",
            "hi": "आप मंडी में बेचना चाहते हैं या बेहतर भाव के लिए भंडारण करेंगे?",
            "kn": "ಮಂಡಿಗೆ ಮಾರಾಟ ಮಾಡುತ್ತೀರಾ ಅಥವಾ ಉತ್ತಮ ಬೆಲೆಗೆ ಸಂಗ್ರಹಿಸುತ್ತೀರಾ?",
        },
        "categories": [],
    },
]

GENERAL_TOPICS: List[dict] = [
    {
        "id": "soil",
        "keys": ["soil", "mitti", "ph", "organic carbon", "compost", "manure", "fym", "vermicompost",
                 "lime", "gypsum", "soil test", "soil health", "मिट्टी", "गोबर", "जांच", "ಮಣ್ಣು", "ಪರೀಕ್ಷೆ"],
        "answer": {
            "en": "Soil health decides the return on every input. Target pH 6.2-7.2, organic carbon above 0.6 percent (3-4 percent is excellent), and a dark crumbly structure. Add 2-4 tonnes of FYM or compost per acre each year, keep mulch or a green cover on bare soil, and correct pH only after a soil test: lime for acidity, gypsum for structure.",
            "hi": "मिट्टी का स्वास्थ्य हर खर्च का रिटर्न तय करता है। लक्ष्य pH 6.2-7.2, जैविक कार्बन 0.6 प्रतिशत से ऊपर (3-4 प्रतिशत उत्तम), और गहरी भुरभुरी बनावट रखें। हर साल प्रति एकड़ 2-4 टन गोबर खाद या कंपोस्ट डालें, खाली मिट्टी पर मल्च या हरी खाद रखें, और pH सिर्फ मिट्टी जांच के बाद सुधारें।",
            "kn": "ಮಣ್ಣಿನ ಆರೋಗ್ಯವೇ ಪ್ರತಿ ಖರ್ಚಿನ ಲಾಭವನ್ನು ನಿರ್ಧರಿಸುತ್ತದೆ. ಗುರಿ pH 6.2-7.2, ಜೈವಿಕ ಇಂಗಾಲ 0.6 ಶೇಕಡಾಕ್ಕಿಂತ ಹೆಚ್ಚು, ಮತ್ತು ಗಾಢ ಉದುರುವ ರಚನೆ. ಪ್ರತಿ ವರ್ಷ ಎಕರೆಗೆ 2-4 ಟನ್ ಗೊಬ್ಬರ ಅಥವಾ ಕಂಪೋಸ್ಟ್ ಸೇರಿಸಿ, ಖಾಲಿ ಮಣ್ಣಿಗೆ ಮಲ್ಚ್ ಇಡಿ.",
        },
        "tips": {
            "en": ["Take a soil sample from 6-8 spots, 15 cm deep, and mix them.",
                   "Repeat the soil test before every new crop cycle."],
            "hi": ["6-8 जगह से 15 सेमी गहरा मिट्टी का नमूना लें और मिलाएँ।",
                   "हर नई फसल से पहले मिट्टी जांच दोहराएँ।"],
            "kn": ["6-8 ಸ್ಥಳಗಳಿಂದ 15 ಸೆಂಮೀ ಆಳದ ಮಣ್ಣಿನ ಮಾದರಿ ತೆಗೆದು ಮಿಶ್ರಣ ಮಾಡಿ.",
                   "ಪ್ರತಿ ಹೊಸ ಬೆಳೆಗೂ ಮೊದಲು ಮಣ್ಣಿನ ಪರೀಕ್ಷೆ ಪುನರಾವರ್ತಿಸಿ."],
        },
        "followup": {
            "en": "Which crop are you planning, and what is your soil — sandy, loam or clay?",
            "hi": "आप कौन सी फसल सोच रहे हैं, और मिट्टी बलुई, दोमट या चिकनी है?",
            "kn": "ಯಾವ ಬೆಳೆ ಬೆಳೆಯುತ್ತೀರಿ, ಮತ್ತು ಮಣ್ಣು ಮರಳು, ಮೆದು ಅಥವಾ ಜಿಗುಟು?",
        },
        "categories": ["organic"],
    },
    {
        "id": "organic",
        "keys": ["organic", "natural", "jaivik", "jeevamrut", "jivamrit", "bio", "biofertilizer", "vermicompost",
                 "जैविक", "जीवामृत", "ಸಾವಯವ", "ಜೀವಾಮೃತ"],
        "answer": {
            "en": "Organic methods work best as a base, not as a rescue. Use 2-4 tonnes of compost per acre, vermicompost for nurseries, jeevamrut for a quick microbial boost, and azotobacter or rhizobium as seed treatment. Organic matter takes two or three seasons to show full effect, so plan it with the soil test.",
            "hi": "जैविक तरीके आधार के रूप में सबसे अच्छे हैं, बचाव के रूप में नहीं। प्रति एकड़ 2-4 टन कंपोस्ट, नर्सरी के लिए वर्मीकंपोस्ट, तेज माइक्रोबियल वृद्धि के लिए जीवामृत, और बीज उपचार के लिए एजोटोबैक्टर या राइजोबियम लें। जैविक पदार्थ का पूरा असर दो-तीन सीजन में दिखता है, इसलिए मिट्टी जांच के साथ योजना बनाएँ।",
            "kn": "ಸಾವಯವ ವಿಧಾನಗಳು ತಳಹದಿಯಾಗಿ ಉತ್ತಮ, ರಕ್ಷಣೆಯಾಗಿ ಅಲ್ಲ. ಎಕರೆಗೆ 2-4 ಟನ್ ಕಂಪೋಸ್ಟ್, ಮಡಿಲಿಗೆ ವರ್ಮಿಕಂಪೋಸ್ಟ್, ತ್ವರಿತ ಸೂಕ್ಷ್ಮಜೀವಿ ಬೆಳವಣಿಗೆಗೆ ಜೀವಾಮೃತ, ಬೀಜ ಚಿಕಿತ್ಸೆಗೆ ಅಜೋಟೋಬ್ಯಾಕ್ಟರ್ ಬಳಸಿ.",
        },
        "tips": {
            "en": ["Never mix fresh manure with seed; it burns the seedling.",
                   "Use organic inputs with the same care as chemical ones: right dose, right time."],
            "hi": ["ताजा गोबर बीज के साथ कभी न मिलाएँ; उससे पौध जल सकता है।",
                   "जैविक चीजें भी उतनी ही सावधानी से लगाएँ: सही मात्रा, सही समय।"],
            "kn": ["ಹಸಿ ಗೊಬ್ಬರವನ್ನು ಬೀಜದೊಂದಿಗೆ ಬೆರೆಸಬೇಡಿ; ಸಸಿ ಸುಡುತ್ತದೆ.",
                   "ಸಾವಯವ ವಸ್ತುಗಳನ್ನೂ ಅದೇ ಎಚ್ಚರದಿಂದ ಬಳಸಿ: ಸರಿಯಾದ ಪ್ರಮಾಣ, ಸರಿಯಾದ ಸಮಯ."],
        },
        "followup": {
            "en": "Is your aim to switch fully to organic, or to add organic inputs to the current plan?",
            "hi": "आपका लक्ष्य पूरी तरह जैविक खेती है, या मौजूदा योजना में जैविक पदार्थ जोड़ना है?",
            "kn": "ಸಂಪೂರ್ಣ ಸಾವಯವಕ್ಕೆ ಬದಲಾಗುತ್ತೀರಾ, ಅಥವಾ ಈಗಿನ ಯೋಜನೆಗೆ ಸಾವಯವ ಸೇರಿಸುತ್ತೀರಾ?",
        },
        "categories": ["organic"],
    },
    {
        "id": "price",
        "keys": ["price", "rate", "cost", "profit", "income", "msp", "subsidy", "loan", "scheme",
                 "भाव", "दाम", "मुनाफा", "सब्सिडी", "ಬೆಲೆ", "ಲಾಭ", "ಸಬ್ಸಿಡಿ"],
        "answer": {
            "en": "Price depends on grade, moisture and timing. Dry and grade the produce, check the daily mandi rate before you sell, and compare two or three buyers. Selling in small lots over a few weeks often beats one panic sale on the day of harvest.",
            "hi": "भाव ग्रेड, नमी और समय पर निर्भर करता है। माल सुखाएँ और ग्रेड करें, बेचने से पहले मंडी का रोज का भाव देखें, और दो-तीन खरीदारों की तुलना करें। कटाई के दिन एक ही बार सब बेचने से कुछ हफ्तों में छोटे-छोटे हिस्से बेचना अक्सर बेहतर रहता है।",
            "kn": "ಬೆಲೆ ಗ್ರೇಡ್, ತೇವಾಂಶ ಮತ್ತು ಸಮಯವನ್ನು ಅವಲಂಬಿಸಿದೆ. ಉತ್ಪನ್ನ ಒಣಗಿಸಿ ಗ್ರೇಡ್ ಮಾಡಿ, ಮಾರಾಟಕ್ಕೆ ಮೊದಲು ಮಂಡಿ ದರ ನೋಡಿ, ಎರಡು-ಮೂರು ಖರೀದಿದಾರರನ್ನು ಹೋಲಿಸಿ.",
        },
        "tips": {
            "en": ["Keep a small record of cost, yield and price for each crop.",
                   "Ask your local agriculture office about current subsidies before you buy."],
            "hi": ["हर फसल की लागत, पैदावार और भाव का छोटा रिकॉर्ड रखें।",
                   "खरीद से पहले स्थानीय कृषि कार्यालय से मौजूदा सब्सिडी पूछें।"],
            "kn": ["ಪ್ರತಿ ಬೆಳೆಯ ವೆಚ್ಚ, ಇಳುವರಿ ಮತ್ತು ಬೆಲೆಯ ಸಣ್ಣ ದಾಖಲೆ ಇಡಿ.",
                   "ಖರೀದಿಗೆ ಮೊದಲು ಸ್ಥಳೀಯ ಕೃಷಿ ಕಚೇರಿಯಲ್ಲಿ ಸಬ್ಸಿಡಿ ವಿಚಾರಿಸಿ."],
        },
        "followup": {
            "en": "Which crop and how much quantity do you plan to sell?",
            "hi": "कौन सी फसल और कितनी मात्रा बेचने की सोच है?",
            "kn": "ಯಾವ ಬೆಳೆ ಮತ್ತು ಎಷ್ಟು ಪ್ರಮಾಣ ಮಾರಾಟ ಮಾಡುತ್ತೀರಿ?",
        },
        "categories": [],
    },
]

_GREET_KEYS = ["hello", "hai", "hi", "hey", "namaste", "namaskar", "namaskara", "good morning",
               "good evening", "greetings", "नमस्ते", "नमस्कार", "ನಮಸ್ಕಾರ"]
_BYE_KEYS = ["bye", "goodbye", "take care", "see you", "end chat", "अलविदा", "बाय", "ವಿದಾಯ"]
_THANK_KEYS = ["thank", "thanks", "dhanyavad", "dhanyavaad", "dhanyavada", "nandri", "धन्यवाद", "ಧನ್ಯವಾದ"]


def _has(text: str, keys: List[str]) -> bool:
    tokens = _clean(text)
    joined = " " + " ".join(tokens) + " "
    for k in keys:
        kp = k.lower().strip()
        if not kp:
            continue
        if " " in kp or not kp.isascii():
            if kp in _BOM.sub('', text.lower()):
                return True
        elif " " + kp + " " in joined:
            return True
    return False


def detect_crop(text: str) -> Optional[str]:
    for cid, crop in CROPS.items():
        if _has(text, crop["keys"] + _CROP_EXTRA_KEYS.get(cid, [])):
            return cid
    return None


def detect_intent(text: str) -> Optional[str]:
    if _has(text, _THANK_KEYS):
        return "thanks"
    if _has(text, _BYE_KEYS):
        return "goodbye"
    if _has(text, _GREET_KEYS) and len(_clean(text)) <= 4:
        return "greeting"
    for intent in INTENTS:
        if _has(text, intent["keys"]):
            return intent["id"]
    for topic in GENERAL_TOPICS:
        if _has(text, topic["keys"]):
            return topic["id"]
    return None


def _get_intent(intent_id: str) -> Optional[dict]:
    for intent in INTENTS:
        if intent["id"] == intent_id:
            return intent
    return None


def _get_topic(topic_id: str) -> Optional[dict]:
    for topic in GENERAL_TOPICS:
        if topic["id"] == topic_id:
            return topic
    return None


def _crop_name(crop_id: str, lang: str) -> str:
    crop = CROPS.get(crop_id) or {}
    return (crop.get("name") or {}).get(lang) or (crop.get("name") or {}).get("en", crop_id)


def _bullets(items: List[str]) -> str:
    return "\n".join("• " + i for i in items if i)


def compose(text: str, lang: str = "en", history: Optional[List] = None) -> dict:
    """Build a reply from crop + intent. Returns a plain dict."""
    lang = lang if lang in ("en", "hi", "kn") else "en"
    crop = detect_crop(text)
    intent_id = detect_intent(text)

    # Remember the crop and the intent across the conversation.
    if history:
        for h in reversed(history[-8:]):
            role = getattr(h, "role", None) or (h.get("role") if isinstance(h, dict) else None)
            content = getattr(h, "content", None) or (h.get("content") if isinstance(h, dict) else None)
            if role != "user" or not content:
                continue
            if crop is None:
                crop = detect_crop(content)
            if intent_id is None:
                intent_id = detect_intent(content)
            if crop or intent_id:
                break

    if intent_id in {"greeting", "goodbye", "thanks"}:
        base = {"greeting": GREETING, "goodbye": CLOSE, "thanks": THANKS}[intent_id]
        return {
            "text": base.get(lang, base["en"]),
            "intent": intent_id,
            "crop": crop,
            "categories": [],
            "suggestions": _suggestions(crop, lang),
        }

    intent = _get_intent(intent_id or "")
    if intent:
        crop_name = _crop_name(crop, lang) if crop else ""
        parts: List[str] = []
        if crop:
            fact = (CROPS[crop]["facts"].get(intent["fact"]) or {}).get(lang) or \
                   (CROPS[crop]["facts"].get(intent["fact"]) or {}).get("en", "")
            parts.append(fact)
            parts.append(intent["template"].get(lang, intent["template"]["en"]))
        else:
            parts.append(INTENT_NO_CROP[intent["id"]].get(lang, INTENT_NO_CROP[intent["id"]]["en"]))
            parts.append(intent["template"].get(lang, intent["template"]["en"]))
        tips = intent["tips"].get(lang) or intent["tips"]["en"]
        parts.append(_bullets(tips))
        follow = intent["followup"].get(lang, intent["followup"]["en"])
        if crop_name and lang == "en":
            follow = f"{_crop_name(crop, 'en').capitalize()}: {follow}"
        parts.append(follow)
        body = "\n\n".join(p for p in parts if p)
        return {
            "text": body,
            "intent": intent["id"],
            "crop": crop,
            "categories": intent.get("categories") or [],
            "suggestions": _suggestions(crop, lang, intent["id"]),
        }

    topic = _get_topic(intent_id or "")
    if topic:
        parts = [topic["answer"].get(lang, topic["answer"]["en"])]
        parts.append(_bullets(topic["tips"].get(lang) or topic["tips"]["en"]))
        parts.append(topic["followup"].get(lang, topic["followup"]["en"]))
        return {
            "text": "\n\n".join(p for p in parts if p),
            "intent": topic["id"],
            "crop": crop,
            "categories": topic.get("categories") or [],
            "suggestions": _suggestions(crop, lang, topic["id"]),
        }

    if crop:
        crop_data = CROPS[crop]
        name = _crop_name(crop, lang)
        intro = CROP_INTRO.get(lang, CROP_INTRO["en"]).format(crop=name)
        lines = [intro]
        for key in ("sowing", "fertilizer", "water"):
            fact = (crop_data["facts"].get(key) or {}).get(lang) or \
                   (crop_data["facts"].get(key) or {}).get("en", "")
            if fact:
                lines.append(fact)
        lines.append(UNKNOWN_INTENT.get(lang, UNKNOWN_INTENT["en"]))
        return {
            "text": "\n\n".join(lines),
            "intent": "overview",
            "crop": crop,
            "categories": ["fertilizers"],
            "suggestions": _suggestions(crop, lang),
        }

    # Nothing recognised: ask a focused question instead of repeating one answer.
    return {
        "text": FALLBACK.get(lang, FALLBACK["en"]),
        "intent": "unknown",
        "crop": None,
        "categories": [],
        "suggestions": _suggestions(None, lang),
    }


INTENT_NO_CROP: Dict[str, Dict[str, str]] = {
    "fertilizer": {
        "en": "I need the crop name to give a real dose. Tell me the crop, the growth stage and (if you have it) the soil-test result — the amount differs a lot between wheat, paddy, cotton and vegetables.",
        "hi": "सही खुराक के लिए फसल का नाम चाहिए। फसल, अवस्था और (अगर हो) मिट्टी जांच बताएँ — गेहूँ, धान, कपास और सब्जियों की मात्रा में बड़ा अंतर है।",
        "kn": "ಸರಿಯಾದ ಪ್ರಮಾಣಕ್ಕೆ ಬೆಳೆಯ ಹೆಸರು ಬೇಕು. ಬೆಳೆ, ಹಂತ ಮತ್ತು (ಇದ್ದರೆ) ಮಣ್ಣಿನ ಪರೀಕ್ಷೆ ಹೇಳಿ — ಗೋಧಿ, ಭತ್ತ, ಹತ್ತಿ ಮತ್ತು ತರಕಾರಿಗಳ ಪ್ರಮಾಣ ಬಹಳ ಬೇರೆ.",
    },
    "irrigation": {
        "en": "The watering interval depends on the crop, the soil and the weather. Tell me the crop and whether your soil is sandy, loam or clay.",
        "hi": "सिंचाई का अंतराल फसल, मिट्टी और मौसम पर निर्भर है। फसल बताएँ और मिट्टी बलुई, दोमट या चिकनी है।",
        "kn": "ನೀರಿನ ಅಂತರ ಬೆಳೆ, ಮಣ್ಣು ಮತ್ತು ಹವಾಮಾನವನ್ನು ಅವಲಂಬಿಸಿದೆ. ಬೆಳೆ ಮತ್ತು ಮಣ್ಣಿನ ಪ್ರಕಾರ ಹೇಳಿ.",
    },
    "pest": {
        "en": "Tell me the crop and what you see — holes in leaves, curling, sticky honeydew, or wilting. A photo helps more than a description.",
        "hi": "फसल बताएँ और क्या दिख रहा है — पत्ती में छेद, मरोड़, चिपचिपा तरल या मुरझाना। फोटो विवरण से ज्यादा मदद करती है।",
        "kn": "ಬೆಳೆ ಮತ್ತು ಏನು ಕಾಣುತ್ತದೆ ಎಂದು ಹೇಳಿ — ಎಲೆಯಲ್ಲಿ ರಂಧ್ರ, ಮುರುಟು, ಅಂಟು ಅಥವಾ ಬಾಡುವಿಕೆ. ಫೋಟೋ ಸಹಾಯಕ.",
    },
    "disease": {
        "en": "Tell me the crop, the plant part affected, and the colour of the spots. Disease advice without the crop name is only a guess.",
        "hi": "फसल, कौन सा हिस्सा प्रभावित है और धब्बों का रंग बताएँ। फसल के नाम के बिना रोग सलाह सिर्फ अनुमान है।",
        "kn": "ಬೆಳೆ, ಬಾಧಿತ ಭಾಗ ಮತ್ತು ಚುಕ್ಕೆಗಳ ಬಣ್ಣ ಹೇಳಿ. ಬೆಳೆಯ ಹೆಸರಿಲ್ಲದೆ ರೋಗ ಸಲಹೆ ಕೇವಲ ಊಹೆ.",
    },
    "sowing": {
        "en": "Seed rate and spacing change with every crop. Tell me the crop and the season — kharif, rabi or summer.",
        "hi": "बीज दर और दूरी हर फसल में अलग है। फसल और मौसम बताएँ — खरीफ, रबी या गर्मी।",
        "kn": "ಬೀಜ ಪ್ರಮಾಣ ಮತ್ತು ಅಂತರ ಪ್ರತಿ ಬೆಳೆಗೂ ಬೇರೆ. ಬೆಳೆ ಮತ್ತು ಹಂಗಾಮು ಹೇಳಿ — ಖಾರಿಫ್, ರಬಿ ಅಥವಾ ಬೇಸಿಗೆ.",
    },
    "harvest": {
        "en": "Tell me the crop and the days after sowing, and I can say whether it is ready. Moisture at storage is the part most farmers miss.",
        "hi": "फसल और बुवाई के बाद कितने दिन हुए बताएँ, मैं बता सकूँगा कि तैयार है या नहीं। भंडारण की नमी सबसे ज्यादा छूटती है।",
        "kn": "ಬೆಳೆ ಮತ್ತು ಬಿತ್ತನೆಯ ನಂತರ ಎಷ್ಟು ದಿನ ಎಂದು ಹೇಳಿ, ಸಿದ್ಧವೇ ಎಂದು ಹೇಳುತ್ತೇನೆ. ಸಂಗ್ರಹದ ತೇವಾಂಶವೇ ಹೆಚ್ಚು ಕಳೆದುಹೋಗುವ ಅಂಶ.",
    },
}

CROP_INTRO: Dict[str, str] = {
    "en": "Here is a short working plan for {crop}.",
    "hi": "{crop} के लिए छोटी काम की योजना यह है।",
    "kn": "{crop} ಗೆ ಸಣ್ಣ ಕೆಲಸದ ಯೋಜನೆ ಇಲ್ಲಿದೆ.",
}

UNKNOWN_INTENT: Dict[str, str] = {
    "en": "Tell me which part you want to work on: seed and sowing, fertiliser dose, irrigation, pests, or harvest and storage.",
    "hi": "बताएँ किस हिस्से पर काम करना है: बीज और बुवाई, खाद मात्रा, सिंचाई, कीट, या कटाई और भंडारण।",
    "kn": "ಯಾವ ಭಾಗದಲ್ಲಿ ಕೆಲಸ ಮಾಡಬೇಕು ಎಂದು ಹೇಳಿ: ಬೀಜ ಮತ್ತು ಬಿತ್ತನೆ, ಗೊಬ್ಬರ ಪ್ರಮಾಣ, ನೀರಾವರಿ, ಕೀಟ, ಅಥವಾ ಕೊಯ್ಲು ಮತ್ತು ಸಂಗ್ರಹ.",
}

FALLBACK: Dict[str, str] = {
    "en": "I did not catch the crop or the problem in that message. Give me two things and I can help properly:\n\n• the crop, and\n• what you see in the field — for example \"cotton, leaves curling, 40 days after sowing\".\n\nYou can also ask about fertiliser dose, irrigation timing, pests, soil testing, or harvest and storage.",
    "hi": "उस संदेश में फसल या समस्या समझ नहीं आई। दो बातें बताएँ तो मैं ठीक मदद कर सकूँगा:\n\n• फसल कौन सी है, और\n• खेत में क्या दिख रहा है — जैसे \"कपास, पत्तियाँ मुड़ रही हैं, बुवाई के 40 दिन बाद\"।\n\nआप खाद मात्रा, सिंचाई समय, कीट, मिट्टी जांच, या कटाई और भंडारण के बारे में भी पूछ सकते हैं।",
    "kn": "ಆ ಸಂದೇಶದಲ್ಲಿ ಬೆಳೆ ಅಥವಾ ಸಮಸ್ಯೆ ಅರ್ಥವಾಗಲಿಲ್ಲ. ಎರಡು ವಿಷಯ ಹೇಳಿ, ನಾನು ಸರಿಯಾಗಿ ಸಹಾಯ ಮಾಡುತ್ತೇನೆ:\n\n• ಯಾವ ಬೆಳೆ, ಮತ್ತು\n• ಹೊಲದಲ್ಲಿ ಏನು ಕಾಣುತ್ತದೆ — ಉದಾಹರಣೆಗೆ \"ಹತ್ತಿ, ಎಲೆ ಮುರುಟುತ್ತಿದೆ, ಬಿತ್ತನೆಯ 40 ದಿನಗಳ ನಂತರ\".\n\nಗೊಬ್ಬರ ಪ್ರಮಾಣ, ನೀರಾವರಿ ಸಮಯ, ಕೀಟ, ಮಣ್ಣಿನ ಪರೀಕ್ಷೆ ಅಥವಾ ಕೊಯ್ಲು ಬಗ್ಗೆಯೂ ಕೇಳಬಹುದು.",
}


def _suggestions(crop: Optional[str], lang: str, intent: Optional[str] = None) -> List[str]:
    """Two short follow-up questions that fit the crop and intent."""
    name = _crop_name(crop, lang) if crop else ("your crop" if lang == "en" else "आपकी फसल" if lang == "hi" else "ನಿಮ್ಮ ಬೆಳೆ")
    table = {
        "en": {
            "fertilizer": [f"Best time to give urea to {name}?", f"How much potash does {name} need?"],
            "irrigation": [f"How often should I water {name}?", f"Can I use drip for {name}?"],
            "pest": [f"How do I stop pests on {name} without heavy spray?", f"Which trap works for {name}?"],
            "disease": [f"How do I stop the disease spreading in {name}?", f"Is seed treatment enough for {name}?"],
            "sowing": [f"Which variety of {name} suits my area?", f"Seed rate for one acre of {name}?"],
            "harvest": [f"How do I store {name} safely?", f"When is {name} ready to cut?"],
        },
        "hi": {
            "fertilizer": [f"{name} को यूरिया कब दें?", f"{name} को कितना पोटाश चाहिए?"],
            "irrigation": [f"{name} को कितने दिन में पानी दें?", f"{name} में ड्रिप लगा सकते हैं?"],
            "pest": [f"{name} में कीट कम छिड़काव से कैसे रोकें?", f"{name} के लिए कौन सा ट्रैप ठीक है?"],
            "disease": [f"{name} में रोग फैलने से कैसे रोकें?", f"{name} के लिए बीज उपचार पर्याप्त है?"],
            "sowing": [f"{name} की कौन सी किस्म मेरे इलाके के लिए ठीक है?", f"एक एकड़ {name} के लिए बीज कितना?"],
            "harvest": [f"{name} का भंडारण सुरक्षित कैसे करें?", f"{name} कटाई के लिए तैयार कब होगी?"],
        },
        "kn": {
            "fertilizer": [f"{name}ಗೆ ಯೂರಿಯಾ ಯಾವಾಗ ನೀಡಬೇಕು?", f"{name}ಗೆ ಎಷ್ಟು ಪೊಟ್ಯಾಷ್ ಬೇಕು?"],
            "irrigation": [f"{name}ಗೆ ಎಷ್ಟು ದಿನಕ್ಕೆ ನೀರು ಹಾಕಬೇಕು?", f"{name}ಗೆ ಡ್ರಿಪ್ ಬಳಸಬಹುದೇ?"],
            "pest": [f"{name} ನಲ್ಲಿ ಕೀಟವನ್ನು ಕಡಿಮೆ ಸಿಂಪಡಣೆಯಿಂದ ತಡೆಯುವುದು ಹೇಗೆ?", f"{name}ಗೆ ಯಾವ ಬಲೆ ಉತ್ತಮ?"],
            "disease": [f"{name} ನಲ್ಲಿ ರೋಗ ಹರಡದಂತೆ ತಡೆಯುವುದು ಹೇಗೆ?", f"{name}ಗೆ ಬೀಜ ಚಿಕಿತ್ಸೆ ಸಾಕೇ?"],
            "sowing": [f"{name} ನ ಯಾವ ತಳಿ ನನ್ನ ಪ್ರದೇಶಕ್ಕೆ ಸರಿ?", f"ಒಂದು ಎಕರೆ {name}ಗೆ ಎಷ್ಟು ಬೀಜ?"],
            "harvest": [f"{name} ಅನ್ನು ಸುರಕ್ಷಿತವಾಗಿ ಸಂಗ್ರಹಿಸುವುದು ಹೇಗೆ?", f"{name} ಕೊಯ್ಲಿಗೆ ಯಾವಾಗ ಸಿದ್ಧ?"],
        },
    }
    lang_table = table.get(lang, table["en"])
    if intent and intent in lang_table:
        return lang_table[intent]
    if lang == "en":
        return ["How much fertiliser for wheat?", "How often should I water tomato?"]
    if lang == "hi":
        return ["गेहूँ के लिए कितनी खाद?", "टमाटर में कितने दिन में पानी?"]
    return ["ಗೋಧಿಗೆ ಎಷ್ಟು ಗೊಬ್ಬರ?", "ಟೊಮೇಟೊಗೆ ಎಷ್ಟು ದಿನಕ್ಕೆ ನೀರು?"]


def match(text: str) -> Optional[dict]:
    """Kept for compatibility: return the intent or general topic dict."""
    intent_id = detect_intent(text)
    found = _get_intent(intent_id or "")
    if found:
        return found
    return _get_topic(intent_id or "")


def recommend_products(
    query: str,
    products: List[Dict],
    lang: str = "en",
    prefer: Optional[List[str]] = None,
    limit: int = 3,
) -> List[Dict]:
    """Rank catalogue products for a question; fall back to a category match."""
    tokens = {t for t in _clean(query) if len(t) > 2}
    prefer = prefer or []
    ranked = []
    for p in products:
        if not isinstance(p, dict) or not p.get("slug"):
            continue
        words = set(_clean(str(p.get("name_en_txt") or p.get("name") or ""))) | \
            set(_clean(str(p.get("slug") or "")))
        score = sum(2 for t in tokens if t in words)
        cat = str(p.get("category") or "")
        if score and prefer and cat in prefer:
            score += 2
        if score:
            ranked.append((score, p))
    ranked.sort(key=lambda x: -x[0])

    result = []
    for _, p in ranked[:limit]:
        result.append({
            "slug": p.get("slug", ""),
            "name_en_txt": p.get("name_en_txt") or p.get("name", ""),
            "category": p.get("category", ""),
            "price": p.get("price", 0),
            "unit": p.get("unit", ""),
            "url": p.get("url") or "/agrifert-php/product.php?slug=" + str(p.get("slug", "")),
            "reason": "",
        })
    if result:
        return result

    # Nothing matched by words: show the most relevant category instead.
    for p in products:
        if not isinstance(p, dict) or not p.get("slug"):
            continue
        if prefer and str(p.get("category") or "") in prefer:
            result.append({
                "slug": p.get("slug", ""),
                "name_en_txt": p.get("name_en_txt") or p.get("name", ""),
                "category": p.get("category", ""),
                "price": p.get("price", 0),
                "unit": p.get("unit", ""),
                "url": p.get("url") or "/agrifert-php/product.php?slug=" + str(p.get("slug", "")),
                "reason": "",
            })
        if len(result) >= 2:
            break
    return result


if __name__ == "__main__":
    for q in ["How much urea for wheat?", "which fertilizer is better for cotton",
              "tomato leaves curling", "hello", "when to sow maize",
              "how to store onion", "best price for rice", "xyz abc"]:
        out = compose(q, "en")
        print("Q:", q)
        print(out["text"][:160].replace("\n", " | "), "\n---")
