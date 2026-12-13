# Legal coverage

Draft for internal use; have it reviewed by the company's labour adviser.

| Function | Obligation |
|---|---|
| Clock in/out, breaks, past-workday corrections (M2) | Art. 34.9 ET: daily register of start and end time, kept 4 years and available to workers, representatives and the Labour Inspectorate. |
| Insert-only audit of every correction with reason, author and timestamp (M2) | Reliability and traceability of the register (art. 34.9 ET). |
| Server-side time only | The register must be objective; browser clocks can be altered. |
| CSV/PDF export per person and period (M5) | Delivery to the Labour Inspectorate and to workers on request. |
| Absence types, balances and calendar (M3/M4) | Art. 38 ET (30 natural days of holiday, never paid out), art. 37 ET (paid leaves, force majeure art. 37.9, bereavement art. 37.3.b), art. 23 ET (exams). Values are editable because the rules change. |
| Sick leave stores only type and dates | GDPR art. 9: health data has reinforced protection; data minimisation (art. 5.1.c). No diagnosis or medical documents. |
| No geolocation or IP in time entries | Data minimisation. |
| Privacy notice at first access, self-service view of own record (M5) | GDPR arts. 12-15 and LOPDGDD. |
| Retention: 4 years minimum, no cleanup job for time records | Art. 34.9 ET. |
| Password hashing, CSRF, HTTPS, security headers, login throttling | GDPR art. 32: security of processing. |
