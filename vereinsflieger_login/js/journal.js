/* SPDX-License-Identifier: AGPL-3.0-or-later */
(() => {
    "use strict";
    const translate = (text, parameters={}) => OC.L10N.translate("vereinsflieger_login", text, parameters, undefined, {escape:false,sanitize:false});
    const init = async () => {
        const root=document.getElementById("vf-journal"); if(!root) return;
        const el=id=>document.getElementById("vf-journal-"+id);
        const events={login_blocked:translate("Login blocked by IP protection"),login_refused:translate("Login refused"),login_success:translate("Login completed"),login_error:translate("Login could not be completed"),session_error:translate("Native login session failed"),download_success:translate("Blocklist download completed"),download_failed:translate("Blocklist download failed"),mail_failed:translate("Blocklist notification could not be delivered"),journal_enabled:translate("App log recording enabled"),journal_disabled:translate("App log recording disabled")};
        const reasons={source:translate("Downloaded blocklist"),manual:translate("Manual blocklist"),whitelist:translate("Allowed by whitelist"),credentials:translate("Credentials rejected"),two_factor:translate("Vereinsflieger 2FA required or rejected"),login_pause:translate("Login pause active"),local_budget:translate("Daily API budget exhausted"),local_hour_budget:translate("Hourly API budget exhausted"),provider_pause:translate("Provider pause active"),rate_limit:translate("Provider rate limit"),unavailable:translate("Provider unavailable"),invalid_response:translate("Invalid provider response"),input_format:translate("Invalid login input"),password_encoding:translate("Unsupported password encoding"),local_only:translate("Local account only"),not_linked:translate("Account not linked"),admin_mapping:translate("Administrator requires explicit account link"),missing_profile:translate("Required profile data missing"),sso_required:translate("Vereinsflieger login required"),sso_disabled:translate("Vereinsflieger login disabled"),https_required:translate("HTTPS required"),ip_check_unavailable:translate("IP protection unavailable"),nextcloud_throttle:translate("Nextcloud brute-force protection"),unexpected:translate("Unexpected login error"),incomplete:translate("Login expired or not completed"),last_valid_retained:translate("Last valid list retained"),before_login:translate("Before native login"),complete_login:translate("Creating native login"),session_token:translate("Creating session token"),two_factor_stage:translate("Native two-factor authentication"),remember_cookie:translate("Creating remember cookie")};
        const channels={sso:translate("Vereinsflieger"),native:translate("Nextcloud"),remember:translate("Remembered login"),system:translate("System")};
        const levels={info:translate("Information"),warning:translate("Warning"),error:translate("Error")};
        let busy=false,loaded=false,cursors=[0],next=null;
        const nav=document.querySelector("#vf-admin .vf-nav"),link=document.createElement("a");link.href="#vf-journal";link.textContent=translate("App login log");nav.insertBefore(link,nav.querySelector('[href="#vf-maintenance"]'));
        const request=async(action,body)=>{
            const r=await fetch(OC.generateUrl("/apps/vereinsflieger_login/admin/journal"+(action?"/"+action:"")),{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json",requesttoken:OC.requestToken},body:JSON.stringify(body)});
            let data;try{data=await r.json();}catch{throw new Error(translate("The app login log is unavailable. Native Nextcloud logging remains active."));}
            if(!r.ok)throw new Error(data.message||translate("The app login log is unavailable. Native Nextcloud logging remains active."));return data;
        };
        const controls=()=>{el("prev").disabled=busy||cursors.length===1;el("next").disabled=busy||next===null;el("save").disabled=busy||!loaded;};
        const task=async(work)=>{if(busy)return;busy=true;controls();try{await work();}catch(e){el("message").textContent=e.message;}finally{busy=false;controls();}};
        const render=(data,initial)=>{
            if(initial){el("enabled").checked=data.settings.enabled;el("retention").value=data.settings.retentionDays;loaded=true;}
            el("items").replaceChildren();
            for(const row of data.items){
                const item=document.createElement("article");item.className="vf-journal-entry";
                const heading=document.createElement("strong");heading.textContent=(levels[row.severity]||row.severity)+" · "+(events[row.eventcode]||row.eventcode);
                const meta=document.createElement("div");meta.textContent=new Date(row.createdat*1000).toLocaleString(document.documentElement.lang||undefined)+" · "+(channels[row.channel]||row.channel)+(row.username?" · "+translate("Account: {account}",{account:row.username}):"")+(row.ipaddress?" · "+translate("IP: {ip}",{ip:row.ipaddress}):"");
                const detail=document.createElement("div");detail.textContent=(reasons[row.reason]||row.reason)+(row.source?" · "+translate("Source: {source}",{source:row.source}):"")+(row.network?" · "+translate("Matching network: {network}",{network:row.network}):"")+(row.detail?" · "+row.detail:"");
                item.append(heading,meta,detail);el("items").append(item);
            }
            if(data.items.length===0)el("items").textContent=translate("No app log events match this filter.");
            next=data.nextBefore;el("page").textContent=translate("Page {page}",{page:cursors.length});
        };
        const load=async(initial=false)=>{const data=await request("",{before:cursors.at(-1),search:el("search").value,severity:el("severity").value});render(data,initial);el("message").textContent=el("enabled").checked?translate("Parallel recording is enabled. Native logging remains active."):translate("Parallel recording is disabled. Existing events remain visible.");};
        el("save").addEventListener("click",()=>task(async()=>{const data=await request("save",{enabled:el("enabled").checked,retentionDays:Number(el("retention").value)});cursors=[0];await load();el("message").textContent=data.message;}));
        el("refresh").addEventListener("click",()=>task(async()=>{cursors=[0];await load();}));
        el("severity").addEventListener("change",()=>task(async()=>{cursors=[0];await load();}));
        el("search").addEventListener("keydown",e=>{if(e.key==="Enter"){e.preventDefault();task(async()=>{cursors=[0];await load();});}});
        root.addEventListener("input",e=>e.stopPropagation());
        root.addEventListener("keydown",e=>{if(e.key==="Enter"&&e.target.tagName!=="BUTTON")e.preventDefault();});
        el("next").addEventListener("click",()=>task(async()=>{if(next!==null){cursors.push(next);await load();}}));
        el("prev").addEventListener("click",()=>task(async()=>{if(cursors.length>1){cursors.pop();await load();}}));
        await task(()=>load(true));
    };
    if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",init);else init();
})();
