/* SPDX-License-Identifier: AGPL-3.0-or-later */
(() => {
    "use strict";
    const translate = (text, parameters = {}) => OC.L10N.translate("vereinsflieger_login", text, parameters, undefined, {escape:false, sanitize:false});
    const init = async () => {
        const root = document.getElementById("vf-ip-protection");
        if (!root) return;
        const form = document.getElementById("vf-ip-form");
        const rows = document.getElementById("vf-ip-sources");
        const message = document.getElementById("vf-ip-message");
        const result = document.getElementById("vf-ip-test-result");
        let saved = null;
        let loaded = false;
        let busy = false;
        const time = (stamp) => stamp ? new Date(stamp * 1000).toLocaleString(document.documentElement.lang || undefined) : translate("Never");
        const request = async (action, body = {}) => {
            const response = await fetch(OC.generateUrl("/apps/vereinsflieger_login/admin/blocklists" + (action ? "/" + action : "")), {
                method: "POST", credentials: "same-origin",
                headers: {"Content-Type":"application/json", requesttoken:OC.requestToken}, body:JSON.stringify(body),
            });
            let data;
            try { data = await response.json(); } catch { throw new Error(translate("Unable to load IP protection. Check your session and administrator access.")); }
            if (!response.ok) throw new Error(data.message || translate("Unable to load IP protection. Check your session and administrator access."));
            return data;
        };
        const setBusy = (value) => {
            busy = value;
            root.querySelectorAll("button, input, select, textarea").forEach(el => { el.disabled = value || !loaded; });
        };
        const task = async (work) => {
            if (busy) return;
            setBusy(true);
            try { await work(); } catch (error) { message.textContent = error.message; }
            finally { setBusy(false); }
        };
        const label = (text, input) => {
            const element = document.createElement("label");
            element.append(document.createTextNode(text), input);
            return element;
        };
        const sourceRow = (source = {}) => {
            const row = document.createElement("div"); row.className = "vf-ip-source";
            const enabled = document.createElement("input"); enabled.type = "checkbox"; enabled.checked = source.enabled !== false; enabled.dataset.field = "enabled";
            const url = document.createElement("input"); url.type = "url"; url.required = true; url.maxLength = 2048; url.placeholder = "https://example.org/blocklist.txt"; url.value = source.url || ""; url.dataset.field = "url";
            const interval = document.createElement("select"); interval.dataset.field = "interval";
            for (let hour = 1; hour <= 24; hour++) interval.add(new Option(hour === 1 ? translate("1 hour") : translate("{hours} hours", {hours:hour}), hour * 60));
            for (let day = 2; day <= 7; day++) interval.add(new Option(translate("{days} days", {days:day}), day * 1440));
            const minutes = source.intervalMinutes || 120;
            if (![...interval.options].some(option => Number(option.value) === minutes)) interval.add(new Option(translate("Previous interval: {minutes} minutes", {minutes}), minutes));
            interval.value = minutes;
            const remove = document.createElement("button"); remove.type = "button"; remove.textContent = translate("Remove list"); remove.addEventListener("click", () => row.remove());
            const refresh = document.createElement("button"); refresh.type = "button"; refresh.textContent = translate("Download saved list now");
            refresh.addEventListener("click", () => task(async () => {
                if (!source.id || url.value.trim() !== source.url) throw new Error(translate("Save this list before downloading it."));
                const data = await request("refresh", {id:source.id});
                source = data.settings.sources.find(item => item.id === source.id) || source;
                status.textContent = statusText(source);
                totals(data.settings);
                message.textContent = data.message;
            }));
            const status = document.createElement("p"); status.className = "vf-hint"; status.textContent = statusText(source);
            const active = label(translate("List enabled"), enabled); active.className = "vf-check";
            active.replaceChildren(enabled, document.createTextNode(translate("List enabled")));
            row.append(active, label(translate("HTTPS list URL"), url), label(translate("Refresh interval"), interval), refresh, remove, status);
            rows.append(row);
        };
        const statusText = (source) => {
            const s = source.status || {};
            return translate("IPv4: {ipv4} · IPv6: {ipv6} · Total entries: {total}", {ipv4:s.ipv4 || 0, ipv6:s.ipv6 || 0, total:s.entries || 0}) + "\n" + translate("Entries: {entries} · Last success: {success} · Last attempt: {attempt} · Consecutive failures: {failures}", {
                entries:s.entries || 0, success:time(s.lastSuccess), attempt:time(s.lastAttempt), failures:s.failures || 0,
            }) + " · " + (s.error ? translate("Download failed; last valid list retained.") : (s.lastSuccess ? translate("Download OK") : translate("Not downloaded yet")))
                + (s.mailError ? " · " + translate("Admin email could not be delivered to all recipients.") : (s.mailNotified ? " · " + translate("Administrators notified by email.") : ""));
        };
        const totals = settings => {
            const sums = settings.totals || {ipv4:0, ipv6:0, entries:0};
            document.getElementById("vf-ip-totals").textContent = translate("All downloaded lists — IPv4: {ipv4} · IPv6: {ipv6} · Total: {total}", {ipv4:sums.ipv4, ipv6:sums.ipv6, total:sums.entries});
        };
        const render = (settings) => {
            loaded = true;
            saved = settings;
            totals(settings);
            form.elements.ipEnabled.checked = settings.enabled;
            form.elements.ipScope.value = settings.scope;
            form.elements.ipAllow.value = settings.allow;
            form.elements.ipDeny.value = settings.deny;
            form.elements.ipNotify.checked = settings.notifyAdmins;
            form.elements.ipThreshold.value = settings.mailAfterFailures;
            rows.replaceChildren(); settings.sources.forEach(sourceRow);
        };
        document.getElementById("vf-ip-add").addEventListener("click", () => {
            if (rows.children.length >= 10) { message.textContent = translate("Configure at most 10 HTTPS lists."); return; }
            sourceRow();
        });
        form.addEventListener("submit", (event) => {
            event.preventDefault();
            task(async () => {
                const settings = {
                    enabled:form.elements.ipEnabled.checked, scope:form.elements.ipScope.value,
                    allow:form.elements.ipAllow.value, deny:form.elements.ipDeny.value,
                    notifyAdmins:form.elements.ipNotify.checked, mailAfterFailures:Number(form.elements.ipThreshold.value),
                    sources:[...rows.children].map(row => ({url:row.querySelector('[data-field="url"]').value.trim(), intervalMinutes:Number(row.querySelector('[data-field="interval"]').value), enabled:row.querySelector('[data-field="enabled"]').checked})),
                };
                const data = await request("save", {settings}); render(data.settings); message.textContent = data.message;
            });
        });
        document.getElementById("vf-ip-test-form").addEventListener("submit", event => {
            event.preventDefault();
            task(async () => {
                const data = await request("test", {ip:event.target.elements.ip.value.trim()});
                const r = data.result;
                result.textContent = (r.reason === "whitelist" ? translate("Allowed by whitelist") : (r.blocked ? translate("Blocked") : translate("No blocklist match")))
                    + (r.network ? " · " + translate("Matching network: {network}", {network:r.network}) : "")
                    + (r.source ? " · " + translate("Source: {source}", {source:r.source}) : (r.reason === "manual" ? " · " + translate("Manual blocklist") : ""))
                    + (saved && !saved.enabled ? " · " + translate("Login protection is currently disabled.") : "");
            });
        });
        await task(async () => {
            const data = await request(""); render(data.settings);
            document.querySelector('#vf-ip-test-form input').placeholder = data.clientIp || "203.159.90.184";
            message.textContent = translate("IP protection settings loaded. Changes take effect after saving.");
        });
    };
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init); else init();
})();
