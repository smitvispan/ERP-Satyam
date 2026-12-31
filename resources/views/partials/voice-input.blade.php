<style>
.voice-bar{display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding:12px 16px;margin-bottom:14px;border:1px solid #cfe0ed;border-radius:12px;background:#f4f9fc;color:#14253a}
.voice-bar select,.voice-bar button{min-height:36px;padding:6px 12px;border-radius:8px;font-size:13px;font-weight:600}
.voice-bar .voice-btn{background:#0b6e5c;color:#fff;border:1px solid #095849;cursor:pointer}
.voice-bar .voice-btn.listening{background:#c62828;border-color:#9e1c1c;animation:vpulse 1.1s infinite}
.voice-transcript{flex:1;min-width:200px;font-size:13px;color:#2c4459;background:#fff;border:1px dashed #b9cde0;border-radius:8px;padding:7px 10px}
.field-mic-wrap{position:relative;display:flex;align-items:center;gap:6px;width:100%}
.field-mic-wrap>input,.field-mic-wrap>textarea,.field-mic-wrap>select{flex:1;min-width:0}
.mic-mini{flex-shrink:0;min-width:34px;min-height:34px;padding:4px 8px;border-radius:8px;border:1px solid #c6d4e1;background:#fff;color:#14253a;cursor:pointer;font-size:14px}
.mic-mini:hover{background:#e9f4fb;border-color:#2a7fb8}
.mic-mini.listening{background:#c62828;color:#fff;border-color:#9e1c1c;animation:vpulse 1.1s infinite}
.voice-filled{outline:2px solid #16a34a !important;background:#f0fdf4 !important}
@keyframes vpulse{0%,100%{opacity:1}50%{opacity:.65}}
</style>
<script>
(function(){
    const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
    const forms = [...document.querySelectorAll('form.sheet')];
    if (!forms.length) return;

    const LANG_KEY = 'satyam.voice.lang';
    let currentLang = localStorage.getItem(LANG_KEY) || 'gu-IN';
    let activeRec = null;
    let activeBtn = null;

    const wordNumbers = {
        'zero':0,'one':1,'two':2,'three':3,'four':4,'five':5,'six':6,'seven':7,'eight':8,'nine':9,'ten':10,
        'twenty':20,'thirty':30,'forty':40,'fifty':50,'sixty':60,'seventy':70,'eighty':80,'ninety':90,'hundred':100,'thousand':1000,
        'एक':1,'दो':2,'तीन':3,'चार':4,'पांच':5,'पाँच':5,'छह':6,'सात':7,'आठ':8,'नौ':9,'दस':10,
        'बीस':20,'तीस':30,'चालीस':40,'पचास':50,'साठ':60,'सत्तर':70,'अस्सी':80,'नब्बे':90,'सौ':100,'हजार':1000,
        'એક':1,'બે':2,'ત્રણ':3,'ચાર':4,'પાંચ':5,'છ':6,'સાત':7,'આઠ':8,'નવ':9,'દસ':10,
        'વીસ':20,'ત્રીસ':30,'ચાલીસ':40,'પચાસ':50,'સાઠ':60,'સિત્તેર':70,'એંસી':80,'નેવું':90,'સો':100,'હજાર':1000
    };

    const gujHindiDigits = {'૦':'0','૧':'1','૨':'2','૩':'3','૪':'4','૫':'5','૬':'6','૭':'7','૮':'8','૯':'9','०':'0','१':'1','२':'2','३':'3','४':'4','५':'5','६':'6','७':'7','८':'8','९':'9'};

    function normalizeDigits(text){
        return text.replace(/[૦-૯०-९]/g, ch => gujHindiDigits[ch] ?? ch)
                   .replace(/\b(point|dot|પોઇન્ટ|દશાંશ|दशमलव)\b/gi, '.');
    }

    function extractNumber(text){
        const norm = normalizeDigits(text);
        const match = norm.match(/-?\d+(?:\.\d+)?/);
        if (match) return match[0];
        let total = 0, current = 0, found = false;
        for (const tok of norm.toLowerCase().split(/\s+/)) {
            if (wordNumbers[tok] !== undefined) {
                found = true;
                const val = wordNumbers[tok];
                if (val === 100) current = (current || 1) * 100;
                else if (val === 1000) { total += (current || 1) * 1000; current = 0; }
                else current += val;
            }
        }
        return found ? String(total + current) : '';
    }

    const fieldAliases = [
        {keys:['tapping_temp','temp','temperature','તાપમાન','ગરમી','तापमान'], words:['temp','temperature','તાપમાન','ગરમી','तापमान']},
        {keys:['charge_weight_kg','weight','wt','વજન','वजन'], words:['weight','wt','kg','વજન','કિલો','वजन','किलो']},
        {keys:['poured_qty','poured','પોર','પોરિંગ','ढलाई'], words:['poured','pour','પોર','ढलाई']},
        {keys:['good_qty','good','ok_qty','સારા','ઓકે','अच्छा','सही'], words:['good','ok','સારા','ઓકે','अच्छा','सही']},
        {keys:['rejected_qty','rej_qty','reject','rejected','રિજેક્ટ','ખરાબ','रिजेक्ट','खराब'], words:['reject','rejected','rej','રિજેક્ટ','ખરાબ','रिजेक्ट','खराब']},
        {keys:['qty','prod_qty','actual_qty','quantity','જથ્થો','નંગ','માત્રા','मात्रा','नग'], words:['qty','quantity','pieces','pcs','જથ્થો','નંગ','मात्रा','नग']},
        {keys:['heat_no','heat','હીટ','हीट'], words:['heat','હીટ','हीट']},
        {keys:['material_grade','grade','ગ્રેડ','ग्रेड'], words:['grade','ગ્રેડ','ग्रेड']},
        {keys:['shift','શિફ્ટ','शिफ्ट'], words:['shift','શિફ્ટ','शिफ्ट']},
        {keys:['customer','customer_name','ગ્રાહક','पार्टी','ग्राहक'], words:['customer','party','ગ્રાહક','પાર્ટી','ग्राहक','पार्टी']},
        {keys:['notes','remarks','reason','નોંધ','કારણ','રિમાર્ક્સ','कारण','नोट्स'], words:['note','notes','remark','remarks','reason','નોંધ','કારણ','कारण','टिप्पणी']},
        {keys:['unit_price','price','rate','ભાવ','દર','रेट','भाव'], words:['price','rate','ભાવ','દર','रेट','भाव']}
    ];

    function setFieldValue(el, val){
        if (!el || val === '') return;
        if (el.tagName === 'SELECT') {
            const lower = val.toLowerCase();
            const opt = [...el.options].find(o => o.text.toLowerCase().includes(lower) || o.value.toLowerCase().includes(lower));
            if (opt) el.value = opt.value;
        } else if (el.type === 'number') {
            const num = extractNumber(val);
            if (num !== '') el.value = num;
        } else {
            el.value = normalizeDigits(val).trim();
        }
        el.classList.add('voice-filled');
        el.dispatchEvent(new Event('input', {bubbles:true}));
        el.dispatchEvent(new Event('change', {bubbles:true}));
    }

    function applySmartCommands(form, transcript){
        const text = normalizeDigits(transcript);
        let filled = 0;
        for (const rule of fieldAliases) {
            for (const word of rule.words) {
                const re = new RegExp(word + '\\s*[:\\-]?\\s*([^,;]+)', 'i');
                const m = text.match(re);
                if (m) {
                    const target = rule.keys.map(k => form.querySelector('[name="'+k+'"]')).find(Boolean);
                    if (target) {
                        let raw = m[1].trim();
                        if (target.type === 'number') raw = extractNumber(raw);
                        else raw = raw.split(/\s+(?:and|અને|और)\s+/i)[0].trim();
                        if (raw !== '') {
                            setFieldValue(target, raw);
                            filled++;
                            break;
                        }
                    }
                }
            }
        }
        return filled;
    }

    async function enableNoiseSuppression(){
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) return;
        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true }
            });
            setTimeout(() => stream.getTracks().forEach(t => t.stop()), 300);
        } catch (e) {}
    }

    function stopListening(){
        if (activeRec) { try { activeRec.stop(); } catch(e){} activeRec = null; }
        if (activeBtn) { activeBtn.classList.remove('listening'); activeBtn = null; }
    }

    function startListening(btn, onResult, statusEl, continuous){
        if (!SpeechRec) {
            if (statusEl) statusEl.textContent = 'Voice input requires Chrome or Edge browser.';
            return;
        }
        if (activeBtn === btn) { stopListening(); return; }
        stopListening();
        enableNoiseSuppression();

        const rec = new SpeechRec();
        rec.lang = currentLang;
        rec.continuous = !!continuous;
        rec.interimResults = true;
        rec.maxAlternatives = 5;
        activeRec = rec;
        activeBtn = btn;
        btn.classList.add('listening');
        if (statusEl) statusEl.textContent = 'Listening (' + currentLang + ')... Speak clearly';

        rec.onresult = event => {
            let finalText = '', interimText = '';
            for (let i = event.resultIndex; i < event.results.length; i++) {
                const res = event.results[i];
                const best = res[0]?.transcript || '';
                if (res.isFinal) finalText += best + ' ';
                else interimText += best + ' ';
            }
            if (statusEl) statusEl.textContent = (finalText || interimText || 'Listening...').trim();
            if (finalText.trim()) onResult(finalText.trim());
        };
        rec.onerror = event => {
            if (statusEl) statusEl.textContent = 'Mic error: ' + event.error + ' (check mic permission)';
            stopListening();
        };
        rec.onend = () => {
            if (activeBtn === btn) stopListening();
        };
        rec.start();
    }

    forms.forEach(form => {
        const bar = document.createElement('div');
        bar.className = 'voice-bar wide';
        bar.innerHTML =
            '<button type="button" class="voice-btn">&#127908; Voice Fill</button>' +
            '<select aria-label="Voice language">' +
                '<option value="gu-IN">&#2711;&#2753;&#2716;&#2736;&#2750;&#2724;&#2752; (Gujarati)</option>' +
                '<option value="hi-IN">&#2361;&#2367;&#2344;&#2381;&#2342;&#2368; (Hindi)</option>' +
                '<option value="en-IN">English (India)</option>' +
            '</select>' +
            '<span class="voice-transcript">Tap Voice Fill or any field mic (e.g. "temperature 1420", "જથ્થો 50", "वजन 500")</span>';

        const langSelect = bar.querySelector('select');
        langSelect.value = currentLang;
        langSelect.onchange = () => {
            currentLang = langSelect.value;
            localStorage.setItem(LANG_KEY, currentLang);
        };

        const transcriptBox = bar.querySelector('.voice-transcript');
        const mainBtn = bar.querySelector('.voice-btn');
        mainBtn.onclick = () => startListening(mainBtn, text => {
            const count = applySmartCommands(form, text);
            transcriptBox.textContent = text + (count ? ' (Filled ' + count + ' field' + (count > 1 ? 's' : '') + ')' : '');
        }, transcriptBox, true);

        form.prepend(bar);

        form.querySelectorAll('input:not([type=hidden]):not([type=checkbox]):not([type=file]), textarea').forEach(input => {
            if (input.closest('.voice-bar')) return;
            const wrap = document.createElement('div');
            wrap.className = 'field-mic-wrap';
            input.parentNode.insertBefore(wrap, input);
            wrap.appendChild(input);

            const mic = document.createElement('button');
            mic.type = 'button';
            mic.className = 'mic-mini';
            mic.title = 'Speak into this field (' + currentLang + ')';
            mic.setAttribute('aria-label', 'Voice input');
            mic.innerHTML = '&#127908;';
            mic.onclick = () => startListening(mic, text => {
                setFieldValue(input, text);
                transcriptBox.textContent = 'Filled: ' + text;
            }, transcriptBox, false);
            wrap.appendChild(mic);
        });
    });
})();
</script>
