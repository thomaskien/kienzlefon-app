/* 3.9.10 · Aktenaufruf nur für die bestätigte persönliche Nebenstelle. */
(() => {
    'use strict';
    const endpoint = 'telepraxis-telephony.php';
    const groups = { normal: 'Normal', specialist: 'ROT' };
    const states = { dialing:'Wahl gestartet', idle: 'Frei', ringing: 'Klingelt', busy: 'Belegt', offline: 'Nicht erreichbar', unknown: 'Status unbekannt' };
    const reasons = {
        not_supported: 'Funktion nicht verfügbar.', state_unknown: 'Zustand unbekannt.',
        route_unavailable: 'Rufgruppe nicht verfügbar.', global_disabled: 'Fernbedienung deaktiviert.',
        not_eligible: 'Nebenstelle für diese Gruppe nicht freigegeben.', admin_locked: 'Durch Administration gesperrt.',
        last_member: 'Das letzte Mitglied der Gruppe bleibt eingeschaltet.',
    };
    const store = 'kienzlefon_pending_routing_v2:' + location.pathname;
    const uuidPattern = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/;
    const berlinDate = new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Berlin',
        year: 'numeric', month: '2-digit', day: '2-digit' });
    const safe = text => String(text ?? '').replace(/[&<>"']/g, character => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[character]);

    function uuid() {
        const bytes = crypto.getRandomValues(new Uint8Array(16));
        bytes[6] = (bytes[6] & 15) | 64;
        bytes[8] = (bytes[8] & 63) | 128;
        const hex = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
        return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
    }

    async function request(action, options = {}) {
        const query = new URLSearchParams({ action });
        if (action === 'bootstrap' || action === 'status') query.set('display', '1');
        if (options.id) query.set('request_id', options.id);
        const controller = new AbortController();
        const time = setTimeout(() => controller.abort(), 11000);
        try {
            const init = { signal: controller.signal, cache: 'no-store', credentials: 'same-origin' };
            if (options.command) Object.assign(init, {
                method: 'POST', body: JSON.stringify(options.command),
                headers: { 'Content-Type': 'application/json', 'X-Kienzlefon-CSRF': options.csrf },
            });
            const response = await fetch(`${endpoint}?${query}`, init);
            return { status: response.status, ok: response.ok, data: await response.json() };
        } finally {
            clearTimeout(time);
        }
    }

    function readPending() {
        try {
            const items = JSON.parse(sessionStorage.getItem(store) || '[]');
            return new Map(items.filter(item => item && typeof item.extension === 'string' && /^\d{1,12}$/.test(item.extension)
                && Object.hasOwn(groups, item.route) && typeof item.previous === 'boolean'
                && Number.isFinite(item.started) && (item.id === null || (uuidPattern.test(item.id)
                    && uuidPattern.test(item.epoch) && Number.isFinite(Date.parse(item.expires)))))
                .map(({extension, route, previous, started, id, epoch, expires}) =>
                    [`${extension}/${route}`, {extension, route, previous, started, id, epoch, expires}]));
        } catch {
            return new Map();
        }
    }

    const choiceLost = ['selection_changed','phone_removed','phone_forbidden'];
    const deskProblems = {
        phone_unselected:'Bitte ein Telefon auswählen.',
        phone_forbidden:'Telefonsteuerung nicht freigegeben.',
        selection_changed:'Telefonwahl geändert. Bitte erneut auswählen.',
        phone_removed:'Nebenstelle entfernt oder neu angelegt. Bitte erneut auswählen.',
        gdt_unassigned:'Für den Aktenaufruf bitte ein Telefon auswählen.',
        gdt_update_required:'Für den Aktenaufruf bitte die T2med-Middleware aktualisieren.',
        workplace_unassigned:'Kein Telefon zugeordnet.',
        workplace_forbidden:'Die Middleware hat das gewählte Telefon nicht bestätigt.',
        directory_unavailable:'Nebenstellenstatus nicht verfügbar.',
        desk_unavailable:'Telefonstatus nicht verfügbar.',
    };
    const phases = {
        dialing:'Wahl gestartet', ringing:'Klingelt', answered:'Angenommen', waiting:'Wartet', connected:'Im Gespräch',
        dialing_employee:'Eigenes Telefon wird gerufen', ringing_extension:'Eigenes Telefon klingelt',
        employee_answered:'Eigenes Telefon abgehoben', dialing_target:'Ziel wird gerufen', ringing_target:'Ziel klingelt',
        target_answered:'Ziel hat abgehoben', requested:'Angefordert', consult_requested:'Rückfrage angefordert',
        consulting:'Rücksprache', completing:'Übergabe läuft', cancelling:'Rückkehr läuft', returned:'Zurück beim Anrufer',
        transferred:'Übergeben', target_connected:'Ziel verbunden', returning:'Rückruf nach Vermittlung',
        priority_queue:'In der priorisierten Warteschlange', failed:'Fehlgeschlagen', ended:'Beendet',
        unconfirmed:'Verbindung unbestätigt', unknown:'Status unbekannt', cancelled:'Abgebrochen'
    };
    const callReasons = {busy:'Besetzt', rejected:'Abgewiesen', no_answer:'Keine Antwort', no_capacity:'Keine Leitung frei',
        unavailable:'Nicht erreichbar', answered_elsewhere:'Anderweitig angenommen', state_lost:'Verbindung unterbrochen'};
    const noticeDuration = 30000;
    const transferNotices = new Set(['transferred','target_connected','returned','priority_queue','failed','cancelled','ended','unknown']);
    function bubbleStyle(phase) {
        if (['ringing','ringing_extension','ringing_target','returning'].includes(phase)) return 'ringing';
        if (['connected','consulting','target_connected','returned'].includes(phase)) return 'connected';
        return phase === 'failed' ? 'failed' : 'pending';
    }

    const sheetKeys = {V:'book', W:'dial', X:'history'};
    const keys = [...'123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ']
        .filter(key => key !== 'T' && !Object.hasOwn(sheetKeys, key)).join('');
    const pad = `<span class="phone-pad" aria-hidden="true">${'<i></i>'.repeat(9)}</span>`;
    const historyNames = {outgoing:'Ausgehend', answered:'Angenommen', missed:'Verpasst',
        elsewhere:'Anderweitig angenommen', unknown:'Ausgang unbekannt'};
    const dateTime = new Intl.DateTimeFormat('de-DE', {dateStyle:'short', timeStyle:'short', timeZone:'Europe/Berlin'});
    const cleanNumber = value => String(value ?? '').replace(/[\s()./-]/g, '');
    const numberKey = value => cleanNumber(value).replace(/^0049/, '+49').replace(/^\+490?/, '0');
    const collator = new Intl.Collator('de', {sensitivity:'base', numeric:true});

    class PhoneSheet {
        constructor(phone) {
            this.phone = phone;
            this.el = document.getElementById('phone-sheet');
            this.el.addEventListener('keydown', event => this.key(event));
            this.el.addEventListener('click', event => this.click(event));
            this.el.addEventListener('submit', event => {
                event.preventDefault();
                if (this.page === 'dial') this.select(this.el.querySelector('input').value);
                else if (this.page === 'edit') this.save();
            });
            this.el.addEventListener('input', event => {
                if (event.target.matches('.phone-search')) {
                    this.query = event.target.value;
                    this.block = 0;
                    this.tiles();
                }
            });
            this.el.addEventListener('close', () => {
                if (this.el.open) return;
                this.el.replaceChildren();
                this.pickFor = null;
                this.visible = [];
                this.numbers = [];
                this.editing = null;
                this.items = [];
            });
        }

        render(page, title, content) {
            this.page = page;
            this.el.dataset.page = page;
            this.el.innerHTML = `<div class="phone-row"><strong id="phone-title">${safe(title)}</strong>
                <button class="btn" type="button" data-do="close" aria-label="Schließen">Schließen ×</button></div>
                <div class="phone-problem" role="alert"></div>${content}`;
            if (!this.el.open) this.el.showModal();
        }

        error(message) {
            const alert = this.el.querySelector('.phone-problem');
            if (alert) alert.textContent = message;
        }

        refreshAvailability() {
            if (!this.el.open) return;
            const disabled = this.phone.version === 2 && (!this.phone.deskReady() || this.phone.working || this.phone.uncertain);
            for (const button of this.el.querySelectorAll(this.page === 'dial' ? '[type=submit]' : '.choose,[data-number-index]')) {
                button.disabled = Boolean(disabled) || button.hasAttribute('data-unlisted');
            }
        }

        async open(page, pickFor = null) {
            this.pickFor = pickFor;
            this.block = 0;
            this.query = '';
            this.items = null;
            this.visible = [];
            this.client = this.phone.client();
            if (page === 'dial') {
                this.render('dial', pickFor ? 'Vermittlungsziel eingeben' : 'Wahlfeld',
                    `<form><label>Rufnummer<input class="dial-number" type="tel" autocomplete="off" required maxlength="80"></label>
                    <button class="btn btn-primary" type="submit">${pickFor ? 'Ziel übernehmen' : 'Anrufen'}</button></form>`);
                this.el.querySelector('input').focus();
                this.refreshAvailability();
                return;
            }
            const book = page === 'book';
            const title = (book ? 'Telefonbuch' : 'Wahlwiederholung') + (pickFor ? ' · Vermittlungsziel' : '');
            this.render(page, title, `<div class="phone-row">${book ? `<input type="search" class="phone-search" autocomplete="off"
                aria-label="Kontakte suchen" placeholder="Namen suchen"><button class="btn btn-primary" data-do="new">Kontakt anlegen</button>`
                : '<small>Letzte 30 Tage · In der App erfasste Anrufe</small>'}
                <small data-count aria-live="polite"></small><button class="btn" data-do="next" hidden>Weiter <kbd>0</kbd></button></div>
                <div class="phone-grid" tabindex="-1">Wird geladen …</div>`);
            const grid = this.el.querySelector('.phone-grid');
            (this.el.querySelector('input') || grid).focus();
            try {
                const data = await this.phone.local(book ? 'contacts' : 'history');
                if (!grid.isConnected || !this.el.open || this.client !== this.phone.client()) return;
                if (book) this.phone.setContacts(data.contacts);
                this.items = book ? this.phone.contacts : data.entries;
                this.tiles();
            } catch (e) {
                if (grid.isConnected) { grid.replaceChildren(); this.error(e.message); }
            }
        }

        tiles() {
            if (!this.items) return;
            const grid = this.el.querySelector('.phone-grid');
            const book = this.page === 'book';
            const query = this.query.trim().toLocaleLowerCase('de');
            const hits = book ? this.items.filter(c => c.name.toLocaleLowerCase('de').includes(query)) : this.items;
            const pages = Math.ceil(hits.length / keys.length);
            this.block %= pages || 1;
            this.el.querySelector('[data-do="next"]').hidden = pages <= 1;
            this.el.querySelector('[data-count]').textContent = `${hits.length} ${book ? 'Kontakte' : 'Anrufe'}`
                + (pages > 1 ? ` · Seite ${this.block + 1} von ${pages}` : '');
            this.visible = hits.slice(this.block * keys.length, (this.block + 1) * keys.length);
            grid.innerHTML = this.visible.map((item, index) => {
                const numbers = book ? item.numbers : [item.number].filter(Boolean);
                const name = book ? item.name : this.phone.contactName(item.number) || item.name || item.number || 'Rufnummer unbekannt';
                const details = book ? '' : `<small>${historyNames[item.kind]} · ${dateTime.format(item.started * 1000)}</small>`;
                return `<div class="phone-tile">
                    <button class="choose" data-index="${index}" ${numbers.length ? '' : 'disabled data-unlisted'}>
                        <kbd>${keys[index]}</kbd><strong>${safe(name)}</strong>
                        ${name !== numbers[0] && numbers.length ? `<small>${safe(numbers.join(' · '))}</small>` : ''}${details}
                    </button>${book ? `<button type="button" class="btn edit-contact" aria-label="${safe(name)} bearbeiten" data-edit="${index}">✎</button>` : ''}
                </div>`;
            }).join('') || (book ? 'Keine passenden Kontakte.' : 'Keine Anrufe erfasst.');
            grid.scrollTop = 0;
            this.refreshAvailability();
        }

        edit(item = null) {
            this.editing = item;
            this.render('edit', item ? 'Kontakt bearbeiten' : 'Kontakt anlegen',
                `<form><label>Name<input name="name" required maxlength="120" autocomplete="off" value="${safe(item?.name)}"></label>
                ${(item?.numbers || ['']).map((number,i) => this.numberInput(number, i === 0)).join('')}
                <button class="btn" type="button" data-do="add-number">+ Weitere Rufnummer</button>
                <div class="phone-row"><button type="submit" class="btn btn-primary">Speichern</button>
                <button class="btn" type="button" data-do="book">Abbrechen</button>
                ${item ? '<button class="btn btn-danger" type="button" data-do="delete">Löschen</button>' : ''}</div></form>`);
            this.el.querySelector('[name="name"]').focus();
        }

        numberInput(number, first) {
            return `<label>Rufnummer<input name="number" type="tel" maxlength="80" autocomplete="off" value="${safe(number)}" ${first ? 'required' : ''}></label>`;
        }

        async save(remove = false) {
            const form = this.el.querySelector('form');
            if (form.dataset.busy || (remove && !window.confirm(`„${this.editing.name}“ löschen?`))) return;
            form.dataset.busy = '1';
            const data = new FormData(form);
            const payload = {name:data.get('name').trim(), numbers:data.getAll('number').map(n=>n.trim()).filter(Boolean)};
            if (this.editing) Object.assign(payload, {id:this.editing.id, revision:this.editing.revision});
            try {
                const result = await this.phone.local(remove ? 'remove-contact' : 'save-contact', payload);
                if (this.client !== this.phone.client()) return;
                this.phone.setContacts(result.contacts);
                if (form.isConnected) this.open('book', this.pickFor);
            } catch (error) {
                if (form.isConnected) this.error(error.message);
            } finally { delete form.dataset.busy; }
        }

        choose(index) {
            const item = this.visible?.[index];
            if (!item) return;
            if (item.numbers?.length > 1) {
                this.numbers = item.numbers;
                this.render('numbers', item.name, item.numbers.map((number,i) =>
                    `<button class="btn" data-number-index="${i}">${keys[i] ? `<kbd>${keys[i]}</kbd> ` : ''}${safe(number)}</button>`).join('')
                    + '<button class="btn" data-do="book">Zurück</button>');
                this.refreshAvailability();
                this.el.querySelector('[data-number-index]').focus();
            } else if (item.numbers || item.number) this.select(item.numbers?.[0] || item.number);
        }

        select(value) {
            const number = cleanNumber(value);
            if (!/^\+?\d{1,32}$/.test(number)) return this.error('Bitte eine gültige Rufnummer eingeben.');
            if (this.client !== this.phone.client()) return this.el.close();
            if (this.pickFor) {
                if (this.phone.menuCall !== this.pickFor || !this.phone.canTarget(number, true)) {
                    return this.error('Dieses Vermittlungsziel ist derzeit nicht verfügbar.');
                }
                this.phone.target = number;
                this.phone.paintCalls();
                this.el.close();
                this.phone.calls.querySelector('[data-mode]:enabled')?.focus();
            } else {
                if (!this.phone.canTarget(number)) return this.error('Wahl derzeit nicht verfügbar. Bitte den Telefonstatus prüfen.');
                this.el.close();
                this.phone.dial(number);
            }
        }

        click(event) {
            const button = event.target.closest('button');
            if (!button) return;
            const data = button.dataset;
            if (data.do === 'close') this.el.close();
            if (data.do === 'book') this.open('book', this.pickFor);
            if (data.do === 'next') { this.block++; this.tiles(); }
            if (data.do === 'new') this.edit();
            if (data.do === 'delete') this.save(true);
            if (data.do === 'add-number') {
                button.insertAdjacentHTML('beforebegin', this.numberInput('',false));
                button.previousElementSibling.querySelector('input').focus();
            }
            if (data.index !== undefined) this.choose(+data.index);
            if (data.edit !== undefined) this.edit(this.visible[+data.edit]);
            if (data.numberIndex !== undefined) this.select(this.numbers[+data.numberIndex]);
        }

        key(event) {
            if (event.isComposing || event.altKey || event.ctrlKey || event.metaKey || event.repeat) return;
            if (!['book','history','numbers'].includes(this.page)) return;
            const search = event.target.matches('.phone-search');
            if (search && event.key === 'Enter') {
                event.preventDefault();
                this.el.querySelector('.choose:enabled')?.focus();
                return;
            }
            if (search && !/^\d$/.test(event.key)) return;
            const key = event.key.toUpperCase();
            if (!search && Object.hasOwn(sheetKeys, key)) {
                event.preventDefault();
                if (key === 'V' && this.page === 'book') this.el.querySelector('.phone-search').focus();
                else this.open(sheetKeys[key], this.pickFor);
                return;
            }
            if (key === '0' && this.page !== 'numbers') {
                event.preventDefault();
                this.block++;
                this.tiles();
                if (!search) this.el.querySelector('.phone-grid').focus();
                return;
            }
            const index = keys.indexOf(key);
            if (index < 0 || event.key.length !== 1) return;
            event.preventDefault();
            if (this.page === 'numbers') {
                if (this.numbers[index]) this.select(this.numbers[index]);
            } else this.choose(index);
        }
    }

    class Telephony {
        constructor(toggle, panel, workplace, changed, notify, patientButtons, syncMarkup, bookmarkPhone = '') {
            this.toggle = toggle;
            this.panel = panel;
            this.list = panel.querySelector('[data-nst-list]');
            this.workplace = workplace;
            this.changed = changed;
            this.notify = notify;
            this.patientButtons = patientButtons;
            this.syncMarkup = syncMarkup;
            this.sheet = new PhoneSheet(this);
            this.contacts = [];
            this.noticeTimers = new Map();
            this.bookAt = 0;
            this.phoneKey = 'kienzlefon_phone:' + location.pathname;
            this.bookmarkPhone = bookmarkPhone;
            this.bookmarkBlocked = false;
            this.selectedPhone = bookmarkPhone ? '' : localStorage.getItem(this.phoneKey);
            if (this.selectedPhone !== null && !/^\d{0,12}$/.test(this.selectedPhone)) this.selectedPhone = null;
            // A saved v2 choice must remain editable even if that phone has since been deleted.
            this.version = this.selectedPhone === null ? null : 2;
            this.choices = [];
            this.deskGeneration = 0;
            this.deskAt = -Infinity;
            this.calls = document.getElementById('telephony-calls');
            this.calls.addEventListener('change', event => {
                if (event.target.matches('select[data-target]')) { this.target = event.target.value; this.paintCalls(); }
            });
            this.calls.addEventListener('click', event => {
                const button = event.target.closest('button');
                if (!button) return;
                const {menu, mode, control, job} = button.dataset;
                if (button.dataset.pick) {
                    this.openSheet(button.dataset.pick, this.menuCall);
                } else if (button.dataset.dismiss) {
                    this.dismissNotice(button.dataset.dismiss);
                } else if (menu) {
                    this.menuCall = this.menuCall === menu ? '' : menu;
                    this.target = '';
                    this.paint();
                    this.calls.querySelector('select')?.focus();
                } else if (mode && this.target && this.menuCall) {
                    this.action('transfer', {call_id:this.menuCall, target_type:this.targetType(this.target), target:this.target, mode});
                } else if (control) this.action(control, {transfer_id:job});
            });
            document.addEventListener('keydown', event => this.keyboard(event));
            document.addEventListener('focusin', event => {
                if (this.shortcuts && !this.panel.contains(event.target)) { this.shortcuts = null; this.paint(); }
            });
            this.list.addEventListener('click', event => {
                const target = event.target.closest('[data-dial]');
                if (target) this.pickExtension(target.dataset.dial);
                const sheet = event.target.closest('[data-sheet]');
                if (sheet) this.openSheet(sheet.dataset.sheet, this.menuCall);
            });
            this.pending = readPending();
            this.generation = 0;
            this.overview = null;
            this.at = 0;
            this.csrf = null;
            this.clients = [];
            this.lastSummary = '';
            const preference = localStorage.getItem('kienzlefon_telephony_enabled');
            toggle.checked = preference === '1';
            toggle.addEventListener('change', () => {
                localStorage.setItem('kienzlefon_telephony_enabled', toggle.checked ? '1' : '0');
                this.restart();
            });
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden && this.toggle.checked) this.restart();
            });
            panel.addEventListener('toggle', () => { if (!panel.open) this.shortcuts = null; this.paint(); });
            this.list.addEventListener('change', event => {
                const input = event.target.closest('input[data-route]');
                if (input) this.submit(input.dataset.extension, input.dataset.route);
            });
            setInterval(() => {
                if (this.desk && performance.now() - this.deskAt >= 10000) this.loseDesk();
                if (this.toggle.checked) this.paint();
            }, 1000);
            if (preference === null) this.detect();
        }

        client() {
            return this.version === 1 ? this.workplace() : this.station;
        }

        phoneLabel() {
            const id = this.version === 2 ? this.selectedPhone ?? this.boundExtension : this.workplace();
            const number = this.version === 2 ? id : this.clients.find(item => item.id === id)?.extension ?? id;
            return /^\d{1,12}$/.test(number || '') ? number : '—';
        }

        deskIdentity(desk) {
            return this.directory ? desk.extension : desk.client_id;
        }

        directoryStatus(caps) {
            if (caps.call_control_version !== 2 || caps.phone_selection !== 'directory'
                || !Number.isSafeInteger(caps.phone_revision)) throw new Error('Telefonstatus nicht verfügbar.');
            if (this.directory && this.phoneRevision !== caps.phone_revision) this.forgetDesk();
            const first = !this.directory;
            this.directory = true;
            this.version = 2;
            this.phoneRevision = caps.phone_revision;
            this.selectedPhone = caps.extension || '';
            this.station = caps.phone_bound ? caps.extension : null;
            this.directoryAvailable = caps.directory_available;
            this.gdt = caps.gdt_mode === 'selected_extension' && caps.gdt_available === true;
            this.gdtReason = caps.gdt_reason_code;
            this.rights = caps.permissions;
            this.capabilities = caps.desk_available && !caps.reason_code ? caps : null;
            this.deskReason = caps.reason_code;
            this.deskError = deskProblems[caps.reason_code] || '';
            if (first) localStorage.removeItem(this.phoneKey);
        }

        async selectPhone(number) {
            if (this.working || this.preparing || this.uncertain) {
                this.notify('Bitte den laufenden Telefonauftrag abwarten.', true);
                return false;
            }
            if (number && !this.choices.some(item => item.id === number)) {
                this.notify('Bitte eine Nebenstelle aus der Liste auswählen.', true);
                return false;
            }
            this.bookmarkPhone = '';
            this.bookmarkBlocked = false;
            this.forgetDesk();
            this.station = null;
            this.capabilities = null;
            this.deskError = '';
            this.deskReason = null;
            if (!this.directory) {
                this.selectedPhone = number;
                localStorage.setItem(this.phoneKey, number);
                this.restart();
                return true;
            }
            this.working = true;
            this.paint();
            try {
                const response = await request(number ? 'select-phone' : 'release-phone', {
                    csrf:this.csrf,command:{extension:number || this.selectedPhone,phone_revision:this.phoneRevision}
                });
                if (!response.ok) {
                    this.loseDesk(response.data.error);
                    this.notify(this.deskError,true);
                    return false;
                }
                this.directoryStatus(response.data);
                return true;
            } catch {
                this.loseDesk();
                this.notify('Telefonwahl nicht bestätigt. Bitte den Status prüfen.',true);
                return false;
            } finally {
                this.working = false;
                this.restart();
            }
        }

        phoneChoice() {
            if (this.directory) return {extension:this.selectedPhone, phone_revision:this.phoneRevision};
            return this.selectedPhone === null ? {} : {phone_extension:this.selectedPhone};
        }

        commandContext() {
            if (this.directory) return this.phoneChoice();
            return {...this.phoneChoice(),client_id:this.client(),call_control_version:this.version};
        }

        async loadPhoneChoices() {
            if (this.toggle.checked || this.working || this.loadingChoices) return;
            this.loadingChoices = true;
            const generation = this.generation;
            try {
                if (!this.csrf) await this.bootstrap();
                if (this.workplaceActions && !this.capabilities && !this.bookmarkPhone && !this.bookmarkBlocked) await this.probePhone();
                if (this.version !== 2 || this.toggle.checked) return;
                const start = performance.now();
                const result = await request('status');
                if (!result.ok || this.toggle.checked || generation !== this.generation || !Array.isArray(result.data.extensions)) return;
                this.choices = result.data.extensions.map(({id,label}) => ({id,label})).sort((a,b) => Number(a.id) - Number(b.id));
                if (this.bookmarkPhone) await this.applyBookmark(generation, result.data, start);
            } catch {
                this.choices = [];
            } finally {
                this.loadingChoices = false;
                this.paint();
            }
        }

        deskReady() {
            return !this.refreshNeeded && this.desk && this.deskIdentity(this.desk) === this.client()
                && this.desk.available !== false && performance.now() - this.deskAt < 10000;
        }

        canTarget(number, transfer = false) {
            if (!this.workplaceActions || !this.client() || !this.version || this.working) return false;
            if (!this.deskReady() || this.uncertain) return false;
            if (this.version === 1) return !transfer || number !== this.desk.extension;
            if (this.directory && !this.rights.includes(transfer ? 'transfer' : 'dial')) return false;
            const own = this.desk.extensions.find(ext => ext.id === this.desk.extension && ext.own_phone);
            if (!transfer && (!own?.click_to_dial_source || own.state !== 'idle')) return false;
            const ext = this.desk.extensions.find(ext => ext.id === number);
            if (ext) return transfer ? ext.transfer_target : ext.dial;
            return !this.overview?.extensions.some(ext => ext.id === number);
        }

        targetType(number) {
            const directory = this.version === 2 ? this.desk?.extensions : this.overview?.extensions;
            return directory?.some(ext => ext.id === number) ? 'internal' : 'external';
        }

        // History and phone book also authenticate through desk. Serialize its event cursor per tab.
        deskRequest(action, fields = {}) {
            const generation = this.deskGeneration;
            const client = this.client();
            const options = {csrf:this.csrf, command:{...fields, ...this.commandContext()}};
            const check = () => {
                if (generation !== this.deskGeneration || options.csrf !== this.csrf || client !== this.client()) {
                    throw new Error('Telefonzuordnung geändert.');
                }
            };
            const pending = (this.deskQueue || Promise.resolve()).then(async () => {
                check();
                const result = await request(action, options);
                check();
                return result;
            });
            this.deskQueue = pending.then(() => {}, () => {});
            return pending;
        }

        async local(action, fields = {}) {
            if (!this.deskReady()) throw new Error('Telefonstatus nicht verfügbar.');
            const result = await this.deskRequest(action, fields);
            if ([401,403].includes(result.status) || ['session_changed',...choiceLost].includes(result.data.error?.code)) {
                this.loseDesk(result.data.error);
                this.paint();
            }
            if (!result.ok) throw new Error(result.data?.error?.message || 'Telefoniedaten nicht verfügbar.');
            return result.data;
        }

        setContacts(contacts) {
            this.contacts = contacts.sort((a,b) => collator.compare(a.name, b.name) || a.id-b.id);
            this.byNumber = new Map();
            for (const contact of this.contacts) {
                for (const number of contact.numbers) {
                    const key = numberKey(number);
                    const names = this.byNumber.get(key) || new Set();
                    names.add(contact.name);
                    this.byNumber.set(key,names);
                }
            }
            this.paintCalls();
        }

        contactName(number) {
            return [...(this.byNumber?.get(numberKey(number)) || [])].join(' oder ');
        }

        openSheet(page, callId = null) {
            this.shortcuts = null;
            this.paint();
            if (!this.deskReady()) return this.notify(this.deskError || 'Telefonstatus nicht verfügbar.', true);
            this.sheet.open(page, callId);
        }

        pickExtension(id) {
            if (!this.menuCall) return this.dial(id);
            if (!this.canTarget(id,true)) return this.notify('Vermittlungsziel ist nicht verfügbar.',true);
            this.shortcuts = null;
            this.target = id;
            this.paint();
            this.calls.querySelector('[data-mode]:enabled')?.focus();
        }

        keyboard(event) {
            if (event.repeat || event.defaultPrevented || event.isComposing || event.altKey || event.metaKey || event.ctrlKey
                || this.sheet.el.open || event.target.closest?.('input,textarea,select,[contenteditable]:not([contenteditable="false"]),[role="textbox"],dialog[open]')) return;
            if (!this.toggle.checked) return;
            const key = event.key.toUpperCase();
            if (key === 'T') {
                event.preventDefault();
                this.panel.open = !this.panel.open;
                this.shortcuts = null;
                if (this.panel.open && this.workplaceActions && this.deskReady() && this.overview?.extensions.length) {
                    this.shortcuts = this.overview.extensions.map(ext => ext.id);
                }
                this.shortcutPage = 0;
                this.panel.querySelector('summary').focus();
                this.paint();
                return;
            }
            if (!this.workplaceActions || !this.deskReady()) return;
            if (Object.hasOwn(sheetKeys, key)) {
                event.preventDefault();
                this.openSheet(sheetKeys[key], this.menuCall);
                return;
            }
            if (!this.shortcuts || !this.panel.open || !this.client()) return;
            if (event.key === 'Escape' || event.key === 'Tab') { this.shortcuts = null; this.paint(); return; }
            if (key === '0') {
                event.preventDefault();
                this.shortcutPage = (this.shortcutPage + 1) % Math.ceil(this.shortcuts.length / keys.length);
                this.paint();
                return;
            }
            const index = keys.indexOf(key);
            if (index < 0 || event.key.length !== 1) return;
            event.preventDefault();
            const id = this.shortcuts[this.shortcutPage * keys.length + index];
            if (id && this.overview?.extensions.some(ext => ext.id === id)) this.pickExtension(id);
        }

        patientProblem() {
            if (this.bookmarkPhone || this.bookmarkBlocked || !this.selectedPhone) return deskProblems.gdt_unassigned;
            if (!this.gdt) return deskProblems[this.gdtReason] || 'Aktenaufruf nicht verfügbar.';
            if (this.toggle.checked && !this.deskReady()) return 'Telefonstatus nicht bestätigt.';
            return '';
        }

        async openPatient(fields) {
            const problem = this.patientProblem();
            if (problem) return this.notify(problem,true);
            const revision = this.phoneRevision;
            const extension = this.selectedPhone;
            const id = uuid();
            this.working = true;
            this.paint();
            try {
                const result = await request('patient',{csrf:this.csrf,
                    command:{...fields,extension,phone_revision:revision,request_id:id}});
                if (revision !== this.phoneRevision || extension !== this.selectedPhone) return;
                if (!result.ok) {
                    const error = result.data.error;
                    if (['gdt_unassigned','gdt_update_required'].includes(error?.code)) {
                        this.gdt = false;
                        this.gdtReason = error.code;
                        this.capabilities = null;
                    } else if (['csrf_failed','unauthenticated',...choiceLost].includes(error?.code)) this.loseDesk(error);
                    return this.notify(error?.message || 'Aktenaufruf nicht bestätigt.',true);
                }
                if (result.data.status !== 'sent' || result.data.gdt_extension !== extension || result.data.request_id !== id) {
                    return this.notify('Aktenaufruf nicht bestätigt.',true);
                }
                this.notify(result.data.message || 'GDT-Datei an T2med übergeben.');
            } catch {
                this.notify('Aktenaufruf nicht bestätigt.',true);
            } finally {
                this.working = false;
                this.paint();
            }
        }

        // A click on a case must also work with the optional live overview switched off.
        async cardAction(action, fields) {
            if (this.working || this.preparing) return;
            if (action === 'patient' && this.directory) return this.openPatient(fields);
            if (!this.toggle.checked) {
                this.preparing = true;
                const generation = this.generation;
                try {
                    if (!this.csrf) await this.bootstrap();
                    if (generation !== this.generation) return;
                    const start = performance.now();
                    const desk = await this.getDesk();
                    if (generation !== this.generation) return;
                    if (action === 'patient' && this.directory) return this.openPatient(fields);
                    if (!desk) return this.notify(this.deskError || 'Telefon nicht eingerichtet.', true);
                    this.desk = desk;
                    this.deskAt = start;
                    this.refreshNeeded = false;
                } catch {
                    return this.notify('Telefonstatus nicht verfügbar.', true);
                } finally {
                    this.preparing = false;
                }
            }
            return action === 'dial' ? this.dial(fields.number) : this.action(action, fields);
        }

        async action(action, fields) {
            const client = this.client();
            if (this.working) return;
            if (action === 'patient' && this.directory) return this.openPatient(fields);
            if (!client || !this.version || !this.csrf) return this.notify('Bitte zuerst das eigene Telefon einrichten.', true);
            const v2 = this.version === 2;
            if (!this.deskReady() || (this.uncertain && action !== 'patient')) {
                return this.notify('Telefonstatus unklar. Bitte das Telefon prüfen.', true);
            }
            const id = uuid();
            const command = {...fields, ...this.commandContext(), request_id:id};
            const tracked = v2 && action !== 'patient';
            const generation = this.deskGeneration;
            const pending = {id,client,extension:this.desk.extension,epoch:this.desk.pbx_epoch};
            if (tracked) this.pendingCommand = pending;
            this.working = true;
            this.paint();
            try {
                const response = await request(action, {csrf:this.csrf, command});
                if (this.client() !== client || generation !== this.deskGeneration) return;
                const result = response.data;
                if (!response.ok) {
                    if (tracked && response.status >= 500) this.uncertain = pending;
                    if (response.status >= 500 || [401,403].includes(response.status) || ['session_changed','pbx_restarted','revision_conflict',...choiceLost].includes(result.error?.code)) {
                        this.loseDesk(result.error);
                    }
                    return this.notify(result.error?.message || 'Auftrag fehlgeschlagen.', true);
                }
                if (tracked && (result.request_id !== id || !['accepted','failed'].includes(result.state))) {
                    this.uncertain = pending;
                    return this.notify('Ergebnis ungewiss. Der Auftrag wird geprüft.', true);
                }
                if (result.state === 'failed' || ['unknown','failed'].includes(result.phase)) {
                    return this.notify(callReasons[result.reason] || result.message || 'Auftrag nicht bestätigt.', true);
                }
                if (action === 'transfer') { this.menuCall = ''; this.target = ''; }
                this.notify(result.message || (action === 'dial' ? 'Wählauftrag übergeben.' : 'Auftrag übergeben.'));
            } catch {
                if (generation !== this.deskGeneration) return;
                if (tracked) this.uncertain = pending;
                this.loseDesk();
                this.notify('Ergebnis ungewiss. Bitte am Telefon prüfen.', true);
            } finally {
                this.pendingCommand = null;
                if (!this.toggle.checked && this.uncertain === pending) {
                    try { await this.getDesk(); } catch { /* Kein erneuter Wählauftrag. */ }
                }
                this.working = false;
                if (v2) this.refreshNeeded = true;
                this.restart();
            }
        }

        dial(value) {
            const number = cleanNumber(value);
            this.shortcuts = null;
            if (!/^\+?\d{1,32}$/.test(number) || !this.canTarget(number)) {
                return this.notify('Wahl nicht möglich. Bitte Rufnummer und Telefonstatus prüfen.',true);
            }
            return this.action('dial', this.version === 2 ? {target_type:this.targetType(number), target:number} : {number});
        }

        forgetDesk(keepRequest = false) {
            this.deskGeneration++;
            this.desk = null;
            this.boundExtension = '';
            this.menuCall = '';
            this.target = '';
            this.shortcuts = null;
            // The 10 s desk expiry can occur before the command's HTTP timeout.
            this.uncertain = keepRequest ? this.pendingCommand || this.uncertain : null;
            this.pendingCommand = null;
            for (const timer of this.noticeTimers.values()) clearTimeout(timer);
            this.noticeTimers.clear();
            this.sheet.el.close();
            this.contacts = [];
            this.byNumber = null;
            this.bookAt = 0;
        }

        loseDesk(error = {}) {
            const code = error?.code;
            if (code === 'csrf_failed') this.csrf = null;
            if (this.directory && (choiceLost.includes(code) || ['csrf_failed','unauthenticated'].includes(code))) {
                this.selectedPhone = '';
                this.gdt = false;
            }
            const revoked = [...choiceLost,'client_forbidden','session_changed','csrf_failed','workplace_unassigned','workplace_forbidden'].includes(code);
            this.forgetDesk(!revoked);
            this.station = null;
            this.capabilities = null;
            this.deskReason = code;
            if (code === 'directory_unavailable') this.directoryAvailable = false;
            this.deskError = deskProblems[code] || error?.message || 'Telefonstatus nicht verfügbar.';
        }

        async probePhone(choice = this.phoneChoice()) {
            const generation = this.deskGeneration;
            const caps = await request('capabilities',{csrf:this.csrf,command:{abfrage:'telefonie',...choice}});
            if (generation !== this.deskGeneration) return false;
            if (!caps.ok || ![1,2].includes(caps.data.call_control_version)) {
                this.loseDesk(caps.data.error);
                return false;
            }
            if (caps.data.phone_selection === 'directory' || this.directory) {
                this.directoryStatus(caps.data);
                return Boolean(this.capabilities);
            }
            this.version = caps.data.call_control_version;
            this.station = caps.data.client_id;
            this.directoryAvailable = caps.data.directory_available;
            if (this.version === 2 && (!this.station || caps.data.desk_available === false
                || caps.data.workplace_bound === false || this.directoryAvailable === false)) {
                this.loseDesk({code:caps.data.reason_code || 'workplace_unassigned'});
                return false;
            }
            this.capabilities = caps.data;
            return true;
        }

        async applyBookmark(generation, overview, start) {
            const number = this.bookmarkPhone;
            if (!number || !this.workplaceActions || overview.source !== 'live' || performance.now() - start >= 10000) return;
            const listed = this.choices.some(item => item.id === number);
            // Legacy v2 resolves a requested extension on the server. In directory mode
            // capabilities only reports the current session, even with phone_extension.
            const confirmed = await this.probePhone(listed ? {phone_extension:number} : {});
            if (generation !== this.generation || this.bookmarkPhone !== number) return;
            if (this.version !== 2) {
                this.bookmarkPhone = '';
                return;
            }
            if (this.deskReason === 'directory_unavailable') {
                this.selectedPhone = '';
                return;
            }
            this.bookmarkPhone = '';
            if (listed && performance.now() - start < 10000) {
                if (!this.directory && confirmed) {
                    this.selectedPhone = number;
                    return;
                }
                if (this.directory && confirmed && this.station === number) return;
                if (this.directory && (confirmed || this.deskReason === 'phone_unselected')) {
                    this.selectedPhone = '';
                    if (await this.selectPhone(number)) return;
                }
            }
            // No fallback to a different phone and no repeated selection on the next poll.
            this.bookmarkBlocked = true;
            this.selectedPhone = '';
            this.station = null;
            this.capabilities = null;
            if (!listed || !this.deskError) this.deskError = 'Telefon aus dem Bookmark nicht verfügbar. Bitte ein Telefon auswählen.';
        }

        async getDesk() {
            if (!this.workplaceActions || this.bookmarkPhone || this.bookmarkBlocked) return null;
            if (!this.capabilities && !await this.probePhone()) return null;
            const client = this.client();
            if (!client) return null;
            const response = await this.deskRequest('desk');
            if (!response.ok || this.deskIdentity(response.data) !== client || response.data.available === false) {
                this.loseDesk(response.data.error);
                return null;
            }
            const desk = response.data;
            this.deskError = '';
            this.deskReason = null;
            if (this.uncertain && (client !== this.uncertain.client || desk.extension !== this.uncertain.extension
                || (!this.directory && desk.pbx_epoch !== this.uncertain.epoch))) this.uncertain = null;
            if (this.version === 2 && this.uncertain && desk.available) {
                const {id} = this.uncertain;
                let ack = desk.requests?.find(item => item.request_id === id);
                if (!ack || ack.state === 'unknown') {
                    const probe = await this.deskRequest('call-request', {request_id:id});
                    if (!probe.ok && probe.status !== 404) {
                        this.loseDesk(probe.data.error);
                        return null;
                    }
                    if (probe.ok && probe.data.request_id === id) ack = probe.data;
                    if (probe.status === 404) {
                        this.uncertain = null;
                        this.notify('Auftrag nicht gefunden. Bitte den Gesprächsstand prüfen.', true);
                    }
                }
                if (['accepted','failed'].includes(ack?.state) && this.uncertain?.id === id) {
                    this.uncertain = null;
                    this.notify(ack.state === 'accepted' ? 'Telefonauftrag bestätigt.' : 'Telefonauftrag fehlgeschlagen.',ack.state === 'failed');
                }
            }
            return desk;
        }

        dismissNotice(key) {
            clearTimeout(this.noticeTimers.get(key));
            // Keep the dismissal while the middleware still reports this result.
            this.noticeTimers.set(key, null);
            this.paintCalls();
        }

        paintCalls() {
            this.sheet.refreshAvailability();
            const desk = this.toggle.checked && this.deskReady() ? this.desk : null;
            const calls = desk?.calls || [];
            const jobs = desk?.transfers || [];
            const notices = new Set();
            const closeButton = key => {
                notices.add(key);
                if (!this.noticeTimers.has(key)) {
                    this.noticeTimers.set(key, setTimeout(() => this.dismissNotice(key), noticeDuration));
                }
                if (this.noticeTimers.get(key) === null) return null;
                return ` <button type="button" data-dismiss="${safe(key)}" aria-label="Meldung schließen">×</button>`;
            };
            if (this.menuCall && !calls.some(c => c.id === this.menuCall && c.can_transfer)) {
                this.menuCall = '';
                this.target = '';
                if (this.sheet.pickFor) this.sheet.el.close();
            }
            const outgoing = new Map((desk?.outgoing || []).filter(job => job.call_id).map(job => [job.call_id,job]));
            const rows = calls.map(call => {
                const job = outgoing.get(call.id);
                outgoing.delete(call.id);
                const phase = job?.phase || call.state;
                const menu = this.menuCall === call.id;
                const modes = [['blind','Direkt durchstellen'],['attended','Rückfrage starten']]
                    .filter(([mode]) => this.version === 1 || call.allowed_actions?.includes(mode));
                const targets = (desk.extensions || this.overview?.extensions || []).filter(ext =>
                    ext.id !== desk.extension && (this.version === 1 || ext.transfer_target));
                const control = call.can_transfer && modes.length ? `<button type="button" data-menu="${safe(call.id)}" aria-expanded="${menu}">Vermitteln</button>` : '';
                const external = this.target && this.targetType(this.target) === 'external';
                const choices = menu ? `<div class="transfer-options"><label>Ziel <select data-target><option value="">Nebenstelle wählen</option>
                    ${targets.map(e => `<option value="${safe(e.id)}"${this.target === e.id ? ' selected' : ''}>${safe(e.id)} · ${safe(e.label)}</option>`).join('')}
                    ${external ? `<option selected value="${safe(this.target)}">${safe(this.target)}</option>` : ''}</select></label>
                    <button type="button" data-pick="dial">Wahlfeld</button><button type="button" data-pick="book">Telefonbuch</button>
                    ${modes.map(([mode,label]) => `<button type="button" data-mode="${mode}" ${this.target && this.canTarget(this.target,true) && !this.uncertain ? '' : 'disabled'}>${label}</button>`).join('')}</div>` : '';
                const peer = call.peer_number ?? call.number;
                const bookName = this.contactName(peer);
                const patients = this.patientButtons?.(call.treffer, peer, ' <span>oder</span> ');
                const names = [safe(bookName), patients || (!bookName && safe(call.name))].filter(Boolean).join(' · ');
                const phone = peer ? `<span class="call-number"><span class="phone-digits">${names ? '(' + safe(peer) + ')' : safe(peer)}</span></span>` : '';
                const caller = [names, phone].filter(Boolean).join(' ') || 'Unbekannter Anrufer';
                return `<div data-call-id="${safe(call.id)}" class="call-bubble ${bubbleStyle(phase)}"><div class="call-line"><b>${phases[phase] || 'Status unbekannt'}</b> ${caller} ${control}</div>${choices}</div>`;
            });
            for (const job of outgoing.values()) {
                if (['ended','cancelled','target_connected','priority_queue'].includes(job.phase)) continue;
                const close = job.phase === 'failed' ? closeButton(`dial:${job.request_id}`) : '';
                if (close === null) continue;
                rows.push(`<div class="call-bubble ${bubbleStyle(job.phase)}"><b>${phases[job.phase] || 'Status unbekannt'}</b>
                    ${safe(job.number)} ${callReasons[job.reason] || ''}${close}</div>`);
            }
            for (const job of jobs) {
                const actions = [['complete','Gespräch übergeben'],['cancel','Zurück zum Anrufer']].filter(([key]) =>
                    job['can_'+key] && (this.version === 1 || job.allowed_actions?.includes(key)));
                const id = this.version === 2 ? job.transfer_id : job.request_id;
                const close = !actions.length && transferNotices.has(job.phase)
                    ? closeButton(`transfer:${id}:${job.phase}`) : '';
                if (close === null) continue;
                rows.push(`<div class="call-bubble ${bubbleStyle(job.phase)}"><b>${job.mode === 'attended' ? 'Rückfrage mit' : 'Vermittlung an'} ${safe(job.target)}</b>
                    ${safe(job.message || phases[job.phase] || 'Status unbekannt')} ${actions.map(([key,label]) =>
                        `<button type="button" data-control="${key}" data-job="${safe(id)}" ${this.working || this.uncertain ? 'disabled' : ''}>${label}</button>`).join('')}${close}</div>`);
            }
            if (desk) for (const [key,timer] of this.noticeTimers) {
                if (notices.has(key)) continue;
                clearTimeout(timer);
                this.noticeTimers.delete(key);
            }
            if (this.toggle.checked && !desk && (this.deskError || (this.version === 2 && this.desk))) {
                rows.push(`<div class="call-bubble pending">${safe(this.deskError || 'Telefonstatus unbekannt')}</div>`);
            }
            const html = rows.join('');
            if (html === this.callMarkup) return;
            const active = this.calls.contains(document.activeElement) ? document.activeElement : null;
            this.syncMarkup(this.calls, html);
            this.callMarkup = html;
            if (active && active !== document.activeElement) {
                const same = [...this.calls.querySelectorAll('button,select')].find(el =>
                    el.closest('[data-call-id]')?.dataset.callId === active.closest('[data-call-id]')?.dataset.callId
                    && JSON.stringify(el.dataset) === JSON.stringify(active.dataset));
                (same || this.panel.querySelector('summary')).focus({preventScroll:true});
            }
        }

        async detect() {
            try {
                const boot = await request('bootstrap');
                if (localStorage.getItem('kienzlefon_telephony_enabled') !== null
                    || !boot.ok || boot.data?.schema_version !== 1 || !Array.isArray(boot.data.clients)
                    || !boot.data.csrf_token) return;
                this.csrf = boot.data.csrf_token;
                this.clients = boot.data.clients;
                this.workplaceActions = boot.data.workplace_actions === true;
                this.toggle.checked = true;
                this.restart();
            } catch {
                // Die optionale Telefonie kann auf diesem App-Server fehlen.
            }
        }

        restart() {
            clearTimeout(this.timer);
            const generation = ++this.generation;
            if (!this.toggle.checked || (this.desk && this.deskIdentity(this.desk) !== this.client())) {
                this.overview = null;
                this.routingAccess = null;
                this.forgetDesk(!this.toggle.checked);
                this.capabilities = null;
                this.station = null;
                this.directoryAvailable = undefined;
                if (this.version !== 2) this.version = null;
                this.deskError = '';
            }
            this.paint();
            if (this.toggle.checked) this.poll(generation);
        }

        fresh(age) {
            return Number.isInteger(age) && age >= 0 && age + performance.now() - this.at < 10000;
        }

        routingFresh() {
            const state = this.routingAccess?.routing_control;
            return state?.available === true && Number.isInteger(state.age_ms)
                && state.age_ms + performance.now() - this.accessAt < 10000;
        }

        async refreshRoutingAccess(generation) {
            if (this.accessGeneration === generation) return;
            this.accessGeneration = generation;
            const current = () => generation === this.generation && this.toggle.checked;
            try {
                const now = Date.now();
                const checks = await Promise.all([...this.pending].map(async ([key, item]) => {
                    if (item.sending || !item.id || item.applied ||
                        now - (item.lastChecked || 0) < (now - item.started > 30000 ? 5000 : 1800)) return null;
                    item.lastChecked = now;
                    try {
                        return [key, item, await request('request', {id:item.id})];
                    } catch {
                        return null;
                    }
                }));
                if (!current()) return;
                for (const check of checks.filter(Boolean)) this.reconcile(...check);
                const start = performance.now();
                const result = await request('routing-access');
                if (!current()) return;
                const view = result.data;
                this.routingAccess = result.ok && view.schema_version === 2 && view.scope === 'installation'
                    && view.migration_required === false ? view : null;
                this.accessAt = start;
                if (view?.error?.code === 'csrf_failed') this.csrf = null;
                if (!this.routingFresh()) return;
                const state = view.routing_control;
                for (const [key, item] of this.pending) {
                    if (item.sending) continue;
                    // Without a returned ID only a fresh snapshot can resolve the display.
                    if (!item.id || state.pbx_epoch !== item.epoch || (item.applied &&
                        BigInt(state.revision.split(':').at(-1)) >= BigInt(item.applied.split(':').at(-1)))) {
                        this.pending.delete(key);
                    }
                }
            } catch {
                if (current()) this.routingAccess = null;
            } finally {
                if (this.accessGeneration === generation) this.accessGeneration = null;
                if (current()) {
                    this.save();
                    this.paint();
                }
            }
        }

        summary() {
            if (!this.toggle.checked) return [];
            const live = this.overview?.live_counters;
            const current = live?.status === 'current' && this.fresh(live.age_ms);
            const stats = this.overview?.call_statistics?.today;
            const parts = Object.fromEntries(berlinDate.formatToParts(new Date()).map(({type, value}) => [type, value]));
            const date = `${parts.year}-${parts.month}-${parts.day}`;
            const hasCount = stats?.date === date && Number.isInteger(stats.incoming_calls) && stats.status !== 'unavailable';
            const count = hasCount ? stats.incoming_calls : null;
            const hint = hasCount ? [
                ...(stats.routes || []).map(route => `${route.label}: ${route.incoming_calls}`),
                `Ohne erfassten Weg: ${stats.unclassified_calls}`, 'Mehrere Wege pro Anruf möglich.',
            ].join('\n') : 'Tageszählung nicht verfügbar';
            return [
                ['warte', 'Warteschleife', current ? live.waiting : '—'],
                ['ivr', 'IVR', current ? live.ivr : '—'],
                ['ai', 'AI', current && this.overview.ai_enabled === true ? live.ai : null],
                ['heute', 'Anrufe heute', count, hint],
            ].filter(([, , value]) => Number.isInteger(value));
        }

        routingExtensions() {
            if (this.overview?.extensions.length) return this.overview.extensions;
            return (this.routingAccess?.extensions || []).map(row => ({...row, label:'Nebenstelle'}));
        }

        permitted(ext, route) {
            const access = this.routingAccess;
            if (!access?.granted) {
                const routing = this.overview?.routing_control;
                const member = routing?.available && this.fresh(routing.age_ms) ? ext.routing[route] : null;
                return {member, hint:access ? 'Rufgruppen sind für diese App nicht freigegeben.'
                    : 'Freigabe für Rufgruppen derzeit nicht verfügbar.'};
            }
            const routing = access.routing_control;
            const row = access.extensions.find(item => item.id === ext.id)?.routing;
            if (!this.routingFresh() || typeof row?.[route] !== 'boolean') {
                return {member:null, hint:reasons.state_unknown};
            }
            const member = row[route];
            if (!access.remote_enabled || !routing.enabled || this.overview?.source === 'demo') {
                return {member, hint:reasons.global_disabled};
            }
            if (access.reason_code || !this.csrf) {
                return {member, hint:'Rufgruppen sind für diese App nicht freigegeben.'};
            }
            if (!routing.groups.find(group => group.id === route)?.available) {
                return {member, hint:reasons.route_unavailable};
            }
            const permission = row.permissions[route];
            const allowed = member ? permission.can_disable : permission.can_enable;
            const reason = member ? permission.disable_reason : permission.enable_reason;
            return {member, hint:allowed && !reason ? '' : reasons[reason] || 'Änderung gesperrt.'};
        }

        updateCardActions() {
            if (!this.workplaceActions) return;
            const checkDesk = this.toggle.checked;
            for (const button of document.querySelectorAll('[data-workplace-dial], [data-patient]')) {
                const dial = button.dataset.workplaceDial;
                const gdt = this.directory && !dial;
                const hint = gdt ? this.patientProblem() : '';
                const blocked = gdt ? Boolean(hint) : this.bookmarkPhone || this.bookmarkBlocked ||
                    (checkDesk && (dial ? !this.canTarget(cleanNumber(dial)) : !this.deskReady()));
                if (gdt) {
                    if (button.title !== hint) button.title = hint;
                }
                const disabled = Boolean(this.working || blocked);
                if (button.disabled !== disabled) button.disabled = disabled;
            }
        }

        paint() {
            if (this.panel.hidden === this.toggle.checked) this.panel.hidden = !this.toggle.checked;
            this.paintCalls();
            this.updateCardActions();
            const summary = JSON.stringify([this.summary(),this.phoneLabel(),this.version,this.choices]);
            if (summary !== this.lastSummary) {
                this.lastSummary = summary;
                this.changed();
            }
            if (this.panel.hidden || !this.panel.open) return;
            const extensions = this.routingExtensions();
            const individual = new Map((this.deskReady() ? this.desk.extensions || [] : []).map(e => [e.id,e]));
            let content = extensions.length ? extensions.map(ext => {
                const reported = individual.get(ext.id)?.state ?? ext.state;
                const state = this.directoryAvailable !== false && this.fresh(ext.state_age_ms)
                    && Object.hasOwn(states, reported) ? reported : 'unknown';
                const boxes = Object.entries(groups).map(([route, label]) => {
                    const current = this.permitted(ext, route);
                    const pending = this.pending.get(`${ext.id}/${route}`);
                    const member = pending ? pending.previous : current.member;
                    const digit = (this.routingAccess || this.overview).routing_control.groups.find(item => item.id === route)?.ivr_digit;
                    const progress = pending && !pending.sending && !pending.id ? 'Ausgang unklar' :
                        Date.now() - (pending?.started || 0) > 30000 ? 'Ausgang wird geprüft' : 'Wird geändert';
                    const hint = pending ? progress : current.hint || (digit ? `IVR-Taste ${digit}` : '');
                    return `<label title="${safe(hint)}"><input type="checkbox" aria-label="${safe(label + ' ' + ext.id)}"
                    data-extension="${safe(ext.id)}" data-route="${route}"${member === true ? ' checked' : ''}
                    ${pending || current.hint ? 'disabled' : ''}>${label}${member === null ? ' —' : ''}${pending ? ` <small>${progress}</small>` : ''}</label>`;
                }).join('');
                const key = this.shortcuts?.slice(this.shortcutPage * keys.length, (this.shortcutPage + 1) * keys.length).indexOf(ext.id) ?? -1;
                const heading = `<strong class="extension-label" title="${safe(ext.label)}">${safe(ext.label)}</strong><strong class="telephony-number">${safe(ext.id)}</strong>`;
                const contact = this.workplaceActions
                    ? `<button type="button" class="extension-heading extension-contact" data-dial="${safe(ext.id)}" ${this.canTarget(ext.id,!!this.menuCall) ? '':'disabled'} aria-label="Nebenstelle ${safe(ext.id)} ${this.menuCall ? 'als Ziel wählen' : 'anrufen'}">${heading}</button>`
                    : `<div class="extension-heading">${heading}</div>`;
                return `<div class="telephony-extension" data-phone-id="${safe(ext.id)}" data-state="${state}" role="group" aria-label="${safe(ext.label)}, ${safe(ext.id)}, ${states[state]}" title="${states[state]}">${key >= 0 ? `<kbd>${keys[key]}</kbd>` : ''}${contact}
                    <div class="telephony-groups">${boxes}</div></div>`;
            }).join('') : '<span class="telephony-unavailable">Nebenstellenstatus nicht verfügbar.</span>';
            if (this.workplaceActions && this.deskReady()) {
                content += `<div class="telephony-tools">
                    <button class="btn" type="button" data-sheet="book" title="Telefonbuch (V)" aria-label="Telefonbuch">
                        <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
                            <rect x="5" y="2" width="16" height="20" rx="3"/><path d="M3 7h4M3 12h4M3 17h4M9 18c0-5 8-5 8 0"/>
                            <circle cx="13" cy="9" r="2.5"/>
                        </svg>Telefonbuch <kbd>V</kbd></button>
                    <div class="dial-tools"><button class="btn btn-primary" type="button" data-sheet="dial" title="Wahlfeld (W)" aria-label="Wahlfeld">${pad} <kbd>W</kbd></button>
                    <button class="btn redial" type="button" data-sheet="history" title="Wahlwiederholung (X)" aria-label="Wahlwiederholung">
                        <svg aria-hidden="true" width="26" height="20" viewBox="0 0 26 20" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="8.5" cy="10" r="7"/><circle cx="17.5" cy="10" r="7" fill="currentColor"/>
                        </svg> <kbd>X</kbd></button></div>
                </div>`;
            }
            const help = this.panel.querySelector('[data-shortcut-help]');
            const hint = this.shortcuts?.length > keys.length ? '0 · Weitere Nebenstellen' : '';
            if (help.textContent !== hint) help.textContent = hint;
            if (this.lastMarkup !== content) {
                const focus = this.list.contains(document.activeElement) ? document.activeElement.dataset : null;
                this.syncMarkup(this.list, content, this.lastMarkup === '');
                this.lastMarkup = content;
                if (focus?.dial) this.list.querySelector(`[data-dial="${CSS.escape(focus.dial)}"]`)?.focus({preventScroll:true});
                else if (focus?.sheet) this.list.querySelector(`[data-sheet="${focus.sheet}"]`)?.focus({preventScroll:true});
                else if (focus) this.list.querySelector(`input[data-extension="${CSS.escape(focus.extension || '')}"][data-route="${CSS.escape(focus.route || '')}"]`)?.focus({ preventScroll: true });
            }
        }

        save() {
            try {
                const entries = [...this.pending.values()].map(({ sending, ...item }) => item);
                sessionStorage.setItem(store, JSON.stringify(entries));
            } catch {
                // Keep checking open requests in this page even if storage is disabled.
            }
        }

        async bootstrap() {
            const boot = await request('bootstrap');
            if (!boot.ok || boot.data.schema_version !== 1) throw new Error('Telefonie nicht eingerichtet.');
            this.csrf = boot.data.csrf_token;
            this.clients = boot.data.clients;
            this.workplaceActions = boot.data.workplace_actions === true;
        }

        async refreshDesk(generation) {
            if (this.readingDesk || this.working || !this.workplaceActions) return;
            this.readingDesk = true;
            const start = performance.now();
            const sequence = this.deskGeneration;
            const current = () => generation === this.generation && sequence === this.deskGeneration && this.toggle.checked;
            try {
                const desk = await this.getDesk();
                if (!current() || !desk) return;
                if (performance.now() - start >= 10000) return this.loseDesk();
                if (this.boundExtension && (desk.extension !== this.boundExtension || desk.pbx_epoch !== this.epoch)) {
                    this.forgetDesk(this.directory && desk.extension === this.boundExtension);
                }
                if (this.version === 2) {
                    this.boundExtension = desk.extension;
                    this.epoch = desk.pbx_epoch;
                }
                this.desk = desk;
                this.deskAt = start;
                this.refreshNeeded = false;
                if (!this.bookAt || performance.now() - this.bookAt > 60000) {
                    this.bookAt = performance.now();
                    this.local('contacts').then(data => {
                        if (this.deskReady() && this.client() === this.deskIdentity(desk)) this.setContacts(data.contacts);
                    }).catch(() => {});
                }
            } catch {
                if (current()) this.loseDesk();
            } finally {
                this.readingDesk = false;
                if (this.toggle.checked) this.paint();
            }
        }

        async poll(generation) {
            if (this.polling) { this.pollAgain = true; return; }
            this.polling = true;
            const current = () => generation === this.generation && this.toggle.checked;
            try {
                if (!this.csrf) {
                    await this.bootstrap();
                    if (!current()) return;
                }
                this.refreshRoutingAccess(generation);
                if (!this.bookmarkPhone && !this.bookmarkBlocked) this.refreshDesk(generation);
                const start = performance.now();
                const result = await request('status');
                if (!current()) return;
                if (!result?.ok || result.data.schema_version !== 1) throw new Error('Telefonieübersicht nicht verfügbar.');
                result.data.extensions.sort((a, b) => Number(a.id) - Number(b.id) || a.id.length - b.id.length);
                this.overview = result.data;
                this.choices = this.overview.extensions.map(({id,label}) => ({id,label}));
                this.at = start;
                if (this.bookmarkPhone) {
                    await this.applyBookmark(generation, this.overview, start);
                    if (!current()) return;
                    if (!this.bookmarkPhone && !this.bookmarkBlocked) this.refreshDesk(generation);
                }
            } catch {
                if (current()) this.at = -Infinity;
            } finally {
                this.polling = false;
                if (this.pollAgain) {
                    this.pollAgain = false;
                    if (this.toggle.checked) this.poll(this.generation);
                } else if (current()) {
                    this.paint();
                    this.timer = setTimeout(() => this.poll(generation), this.version === 2 || !document.hidden ? 2000 : 15000);
                }
            }
        }

        reconcile(key, item, result) {
            if (this.pending.get(key) !== item) return;
            const job = result.data.request;
            const error = result.data.error;
            if (job) {
                if (job.extension !== item.extension || job.route !== item.route || job.member !== !item.previous
                    || (item.id && item.id !== job.request_id)) return;
                item.id = job.request_id;
                item.epoch = job.pbx_epoch;
                item.expires = job.expires_at;
                if (job.state === 'applied') item.applied = job.result_revision;
                if (!['rejected','expired'].includes(job.state)) return;
            } else if (result.status === 404 && error?.code === 'request_not_found'
                && Date.now() < Date.parse(item.expires) + 5000) return;
            else if (result.ok || result.status >= 500) return;
            this.pending.delete(key);
            if (error?.code === 'csrf_failed') this.csrf = null;
            this.routingAccess = null;
            this.notify(error?.message || 'Rufgruppenänderung wurde abgelehnt.', true);
        }

        async submit(extension, route) {
            const key = `${extension}/${route}`;
            const ext = this.routingExtensions().find(item => item.id === extension);
            if (!Object.hasOwn(groups, route) || !ext || this.pending.has(key)) return;
            const allowed = this.permitted(ext, route);
            if (allowed.hint || !this.csrf) {
                this.lastMarkup = '';
                this.paint();
                return;
            }
            const command = {extension, route, member:!allowed.member};
            const item = {id:null, previous:allowed.member, extension, route, started:Date.now(), sending:true};
            this.pending.set(key, item);
            this.save();
            this.paint();
            try {
                const result = await request('routing', {command, csrf:this.csrf});
                this.reconcile(key, item, result);
            } catch {
                // Never repeat a POST. The middleware alone assigns the request ID.
            } finally {
                item.sending = false;
                if (!item.id && this.pending.has(key)) {
                    this.notify('Ausgang unklar. Die aktuelle Rufgruppe wird neu abgerufen.', true);
                }
                this.save();
                this.restart();
            }
        }
    }

    window.KienzlefonTelephony = Telephony;
})();
