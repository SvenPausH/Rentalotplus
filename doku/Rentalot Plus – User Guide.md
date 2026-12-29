# Rentalot Plus – User Guide

20\. Dez. 2026 · @Sven

## Introduction

Rentalot Plus is a Joomla component for renting out holiday homes, apartments and other rental units. It manages units, prices, enquiries and bookings, shows availability calendars and prices on the website, and synchronises occupancy with booking portals. This guide covers version 22.32 (December 2026) for Joomla 5 and 6.

The component is a fork of the original Rentalot Plus by Les Arbres Design and is developed on GitHub: [github.com/SvenPausH/Rentalotplus](https://github.com/SvenPausH/Rentalotplus). It is licensed under the GNU General Public License. This guide is an independently written new text; it replaces the earlier guide for version 21.06.

**Who it is for:** small landlords with one or a few units who handle enquiries and bookings themselves and show their availability on their own Joomla website. The interface is available in several languages; this guide describes it in English.

**Structure:** The chapters follow the work with the component. After installation and first steps come units, prices and extras, then enquiries, bookings and the website display. Templates, synchronisation, reports, configuration and maintenance follow. Changes from version to version are listed in `CHANGELOG.md` in the repository.

## Installing and updating

Rentalot Plus is installed like any Joomla extension from a ZIP package; Joomla itself offers updates as soon as a new release appears on GitHub.

### Requirements

| Component | Requirement |
| --- | --- |
| Joomla | 4, 5 or 6 (tested up to 6.2.2). From Joomla 7 the installer shows a notice. |
| PHP | at least 7.0, 8.1 or later recommended |
| Database | MySQL 5.5.3 or later, or MariaDB |
| Online payment (optional) | Payage component, version 4.00 or later |

The calendar acceleration (see Configuration) needs a stored procedure in the database. Not every host allows that; without it everything works, just a little slower.

### Installing

1. Download the package `com_rentalotplus_<version>.zip` from [Releases](https://github.com/SvenPausH/Rentalotplus/releases).
2. Upload it in Joomla under **System → Extensions → Install**.
3. Rentalot Plus then appears in the **Components** menu. Continue with the chapter “Getting started”.

### Updating

Joomla reports new versions under **System → Update → Extensions**, because the package registers the GitHub releases as its update server. Alternatively, upload the new package as for an installation; there is no need to uninstall first. Data and settings are kept, and the installer creates new tables, columns and settings itself.

Before updating the live website, back up the database and try the new version on a test installation first.

**Test versions:** new features sometimes appear as a test version first (for example 22.24-beta1, marked as “Pre-release” on GitHub). Joomla only offers them if the update channel “Test versions” is selected under **Configuration → General → Updates**. With “Stable versions only” (the default), only released versions appear. Test versions are meant for test installations.

### Uninstalling

Uninstalling removes the program files; the data stays in the database, and a later reinstallation finds it again. To really delete the data, use the SQL statement shown after uninstalling (tables `#__rentalot_plus_…`).

### Add-on extensions

| Extension | Purpose |
| --- | --- |
| [Rentalot Plus Multi-View](https://github.com/SvenPausH/Rentalotplus-Multiview-Plugin) | Content plugin: show calendars, prices and extras in articles |
| [Rentalot Plus Danalock](https://github.com/SvenPausH/Rentalotplus_Danalock) | Manage PIN codes for a Danalock electronic door lock from the bookings |

## Getting started

After installation, Rentalot Plus is ready in about ten steps; most settings are under **Components → Rentalot Plus → Configuration**.

1. **General:** set the email addresses for notifications, date formats, time zone and country calling code.
2. **Currencies:** check the base currency in which all prices are stored (for example EUR with format 1.234,56).
3. **Units:** create each rental unit, with minimum and maximum stay and security deposit.
4. **Unit attributes:** create features such as Wi-Fi, sauna or pets allowed and assign them to the units.
5. **Prices:** enter a price for each period (menu **Prices**).
6. **Extras:** create final cleaning, bed linen, pet and the like with their prices.
7. **Enquiry and booking options:** decide which fields guests must fill in and whether online booking is possible.
8. **Text templates:** adapt the emails to guests and to yourself.
9. **Menu items** in Joomla for the availability calendar and the enquiry form (chapter “On the website”).
10. **Test:** send an enquiry through the website, convert it to a booking in the back end and check the emails.

If you synchronise occupancy with booking portals, set up **Booking Synchronisation** next (iCal). It also offers an address book of your guests for phones and Fritzbox routers (CardDAV).

## Units and attributes

A unit is anything that can be booked, such as a holiday home or an apartment. Units are created under **Configuration → Units**, features under **Configuration → Unit attributes**.

### Creating a unit

| Field | Meaning |
| --- | --- |
| Unit name | Shown in calendars, selection lists and emails. |
| Maximum occupancy | Highest number of guests; the forms allow no more. |
| Latitude, longitude | Position for the map display. |
| Bookable online | Whether guests can book the unit directly on the website. With “No” only enquiries are possible. |
| Account group | Payage only: separate payment accounts for this unit. |
| Minimum and maximum booking (days) | Allowed length of stay. |
| Security deposit | Amount due with the booking and refunded after departure. |
| Terms and conditions | A separate terms template for this unit instead of the general one. |
| Occupancy surcharge | Extra charge above a certain number of guests: calculation basis (for example a fixed amount per person per night), guests included in the base price, and amount. |
| Long and short description | Texts for the detail page and the search. |

On a multilingual website, the name and descriptions can be translated into each language.

### Different periods

Up to five periods can have their own minimum days, maximum days and deposit, for example summer holidays with at least 7 nights. A period consists of day and month for start and end and then applies every year.

With an additional year it applies only once, for example from 18.12.2026 to 09.01.2027. If only one of the two dates has a year, Rentalot Plus adds the other when saving. The arrival date of the booking decides which period applies.

### Unit attributes

An attribute has a name, an icon and the setting **Searchable**. Searchable attributes are offered as filters in the availability search. Rentalot Plus includes many icons for holiday homes in five colour styles (folder `media/com_rentalotplus/iconsets/` with the subfolders `grey`, `white`, `colour`, `pastel` and `dark`); `ICONS.txt` in the same folder lists the file names and motifs. Your own images from `images/` or `media/` can be selected as well. Which attributes a unit has is set on the unit.

## Prices

Each price applies to one unit and one period, usually a night or a week. The rental price of a booking is the sum of the prices of all periods the stay covers. Prices are managed in the **Prices** menu.

### Creating prices

**New** opens a wizard: unit, start date, a pattern of up to seven sections and an end date (“Repeat until”). Each section has a number of nights, a price, optionally the tariff prices, and a comment. The pattern is repeated until the end date. **Preview** shows the result before saving.

Days for which the unit already has a price are greyed out in the date picker. If the start date is empty, it opens at the first day without a price.

Example: section 1 with 1 night at €145 and the comment “Low season”, repeated from 15.03. to 30.06., creates a price for every night in that period.

### Price fields

| Field | Meaning |
| --- | --- |
| Unit, arrival and departure date | What the price applies to and for which period. Periods of one unit must not overlap. |
| Price | The standard price for this period. |
| Tariff 1, Tariff 2 | Separate prices for bookings from certain sources, for example a booking portal with commission. Empty or 0 means the standard price applies. |
| Discountable | Whether discounts are applied to this period. |
| Comment | Shown as the season name in the price table on the website. |
| Published | Only published prices can be booked. |

Which price applies to a booking depends on its **source** (Configuration → Lead Sources). Each source has a price tariff: standard price, tariff 1 or tariff 2. The tariff columns only appear once at least one source uses a tariff.

### Tools in the price list

| Button | Function |
| --- | --- |
| Edit all | Change the selected prices together on one page. |
| Discount / no discount | Set the discountable flag for several prices at once. |
| Clone | Copy the prices of a unit and period to another unit. |
| Export, Import | Save or load prices as a CSV file; the date and currency format of the file can be chosen. |
| Check missing days | Shows days without a price; no booking is possible there. |
| Price report | Groups prices into seasons; a new season starts whenever a price changes. |

## Extras, discounts, taxes and tourist tax

Extras, discounts, taxes and tourist tax are added to the rental price. All are set up under **Configuration** and calculated automatically for every booking.

### Extras

Extras are bookable additional services such as final cleaning, bed linen, towels or a pet (Configuration → Extras).

| Field | Meaning |
| --- | --- |
| Name, icon, description | Display in the form and in the extras overview. |
| Price type and price | How the price is calculated: per booking, per night, per week or per item, each also per person or only for adults, children or babies. The price is multiplied by the quantity entered. Only with “One-off” it stays the same for any quantity, for example for an additional cleaning charge for any number of dogs. |
| Text after the price | Shown after the price instead of the price type, for example “per dog” or “per set”. Empty: the price type. The text does not affect the calculation. |
| Minimum, maximum available, default | Allowed quantity; a minimum of 1 makes an extra mandatory, such as final cleaning. 0 for “maximum” means no limit. The default is already filled in on the forms and in a new booking in the back end. |
| Units | Which units the extra is offered for. |
| Show in housekeeping report | Whether the extra appears as a column in the housekeeping report, with the quantity or just an “X”. |
| In the enquiry form | “Selectable”: the guest enters the number. “Show only”: the guest sees name, description and price, for example for an energy charge that you calculate yourself. “Not shown”: the extra does not appear on the enquiry page. |
| Count with the guests | Singular and plural, separated by a vertical bar, for example “dog\|dogs”. The variable %T\_GUESTS% then gives “4 people and 2 dogs”. Empty: do not count. |
| Count as tourist tax in the financial report | For an extra that is or was used to charge tourist tax. The reports then treat the amount as tourist tax and not as revenue, for existing bookings too. |

### Discounts

Under **Configuration → Discounts** there are two kinds:

- **Multi-period discount:** from a number of booked price periods (for example from 14 nights) a percentage or fixed amount.
- **Early booking discount:** for bookings a certain number of days before arrival.

Discounts only apply to price periods marked as “discountable”.

### Vouchers

Under **Configuration → Discount Vouchers** you create codes that guests enter when booking. A voucher has a validity period, a percentage or fixed amount, and a maximum number of uses (0 = unlimited). Rentalot Plus counts how often it has been used.

### Taxes and tourist tax

Under **Configuration → Tax** separate tax rates for accommodation and extras can be entered. Without an entry no tax is shown.

The **tourist tax** has a name, a description and a calculation basis, such as a fixed amount per person per night. In addition there are rates for the booking, adults, children and babies, the number of free persons per group, and a maximum number of nights charged. Tax and extras can be included in the calculation if required.

### Tourist tax by season and unit

If the local rates differ by season, for guests with a reduced rate or by the location of the unit, the tourist tax is calculated with rules:

1. Under **Configuration → Tax** select the basis “By season and unit (tourist tax rules)” and save.
2. Under **Configuration → Tourist tax rules** create a rule with **New**.

A rule applies to all units or to certain units. A rule for a certain unit takes precedence. The rates are an amount per person, an amount per booking or a percentage of the rental price.

The local regulations say how the arrival and departure days count. The example shows a stay from 1 to 5 May:

| What is counted | Days charged |
| --- | --- |
| Per night (arrival and departure day count as one day) | 4 days, 1 to 4 May |
| Per day (arrival and departure day count separately) | 5 days, 1 to 5 May |
| Per day without the arrival day | 4 days, 2 to 5 May |
| Once per stay | once, rate of the arrival day |

The table of **seasons** has as many rows as you need:

- Without a year, a row applies every year, also over New Year, for example from 1 November to 28 February.
- A row with a year takes precedence. This way you can enter new rates in advance.
- Amounts per person can be set for adults, reduced-rate adults, children and babies. If a field is empty, reduced-rate adults pay the same as adults, and children and babies are free.
- If the season changes during the stay, each day is charged at the rate of its own season.

**Reduced-rate adults** are some of the adults. In the booking their number is in the field “of which reduced rate”. With **Ask guests about reduced rates** (Configuration → Tax) the field is also shown in the enquiry form and in the online booking, if they ask for the number of people. You can write your own note on who pays the reduced rate.

The calculation is shown in the **Payments** section of the booking. After changes to the period or the people, **Get Prices** calculates it again. New rules do not change existing bookings by themselves.

## Enquiries

An enquiry is a non-binding message from a guest sent through the enquiry form on the website. It does not block any days in the calendar until it is converted into a booking. Enquiries are listed in the **Enquiries** menu.

### Setting up the enquiry form

**Configuration → Enquiry Options** decides what the form shows and asks:

- Subtitle, list of extras and description text (top, bottom or not at all).
- Salutation, message field and lead source, each “not shown”, “optional” or “required”; label and height of the message field.
- On the **Contact details and extras** tab: phone, street, postcode, town and country, each “not shown”, “optional” or “required”, plus the number of people and whether the guest selects the extras in the form.
- Whether the guest receives a copy of the enquiry by email: never, on request or always.
- The privacy policy as a text template or as a link.
- Spam protection: classic captcha (words or sums), Google reCAPTCHA or hCaptcha.

Additional questions, such as the number of dogs or towels, are added through the **User Defined Fields** (chapter “Configuration”).

After sending the form, the guest sees the text template **Enquiry Acknowledgement Text** (Configuration → Text Templates). If it is empty, a standard text appears and the enquiry email to you says so. If that email cannot be sent, the enquiry is still saved: the back end then shows a warning until the list of enquiries is opened.

### Handling enquiries

The list shows in its own column whether an enquiry has been actioned. Clicking the icon or the buttons **Actioned** and **Not actioned** changes this. An enquiry can be opened, edited and deleted.

### Converting to a booking

**Convert To Booking** creates a booking from the enquiry and copies unit, period, name, email and message. Contact details, people and extras are copied as well if the form asks for them. Extras that the guest could not select get their default number. German mobile numbers go to the “Mobile phone” field, all others to “Home phone”. The booking then opens for checking: set the status, check prices and payment schedule, and save.

When saving, Rentalot Plus checks the phone numbers (chapter “Bookings”). If a phone field contains something that is not a number, it must be corrected before saving.

## Bookings

A booking occupies a unit for a period and holds guests, prices and payments. Bookings are created by converting an enquiry, by online booking, by iCal import, or manually in the **Bookings** menu.

### Status

| Status | Meaning | Occupies the calendar |
| --- | --- | --- |
| Provisional | Not yet final, for example until the deposit is paid | yes |
| Booked | Confirmed | yes |
| Completed | Stay finished and settled | yes |
| Inactive | Cancelled, no longer valid | no |
| Blocked | No guest; the unit is closed (own use, repairs) | yes |

A short note on the status can be saved in **Status details**.

### Editing a booking

The edit page is divided into areas:

- **Booking:** unit, status, arrival, departure, guests, booking reference, booking date, voucher, lead source and the guest’s language. “Created by” shows where the booking came from (administrator, online booking, iCal import).
- **Guest:** salutation, name, email, address, phone and mobile.
- **Notes** and **Payment details** for internal remarks.
- **User defined fields** and **Extras** with quantities.
- **Payments:** currency, accommodation price, discount, extras, tourist tax, deposit, and up to four payments with due date, amount and “paid”.

**Get Prices** recalculates the prices from price list, extras, discounts and tourist tax. **Get Schedule** spreads the total over the payments according to the payment schedule in the configuration. Both only take effect when saved.

### Phone numbers

When saving, Rentalot Plus converts phone and mobile to the international format. Spaces, dashes, brackets and “(0)” are removed, “00” becomes “+”, and a leading 0 is replaced by the country calling code (General Configuration, default 49).

| Input | Saved as |
| --- | --- |
| 0171 123 45 67 | +491711234567 |
| 0049 (0)30/1234-567 | +49301234567 |
| +31 6 12345678 | +31612345678 |
| Bello | Error message, not saved |

Guests from abroad should enter their number with “+” and country code; otherwise Rentalot Plus assumes the configured country calling code.

### Emails and documents

The **Email** button opens a message to the guest, filled in from a text template (for example booking confirmation or payment reminder). The text can be changed before sending; every email sent is recorded in the system log. With **Copy to admin**, it is also sent to your own address. **Configuration → General → Copy to admin preselected** sets whether the switch is on from the start.

**Documents** manages the files the guest can download on their “My Booking” page, such as an invoice, directions or house rules. Files can be uploaded here or created from a “My Booking” template. If **Auto** is set to “Yes” in the template, the document is created by itself when the booking is saved, but only once: it does not follow later changes to the booking.

The storage location is the **Document Folder** under Configuration → Booking Options. If it is part of the website, Rentalot Plus blocks direct access to it with an `.htaccess` file. This only works if the folder contains nothing but booking documents; otherwise a warning appears. Without a folder there are no documents.

**Checking the protection:** open the file `index.html` in the document folder in a browser, for example `https://www.example.com/documents/index.html`. “403” or “Forbidden” means the folder is blocked. A blank white page means it is not blocked. “404” means the path is wrong or the protection has not been created yet; in that case, save the booking options once.

**nginx web server:** nginx ignores `.htaccess` files, and Rentalot Plus cannot detect this. There, the document folder belongs in a directory outside the website that PHP is allowed to access. The booking options then contain the full path, for example `/var/www/rentalot-documents`. Move existing documents to the new folder by hand. The `.htaccess` file in the Joomla root directory needs no changes for the documents.

### Rental agreement and booking confirmation as ODT

Letters with your own letterhead, font and signature are designed as a template in LibreOffice Writer. Rentalot Plus fills them with the data of the booking:

1. Create a template in ODT or OTT format and type the variables as normal text, for example `%T_SURNAME%`. They are the same as in the email templates.
2. Upload it with **New** under **Configuration → Document templates (ODT)**. You can also download a sample there.
3. Open **Documents** in the saved booking, select the template and click **Create and download**.
4. Open the file in LibreOffice, check it and export it as a PDF.

The finished documents are not stored on the server. No document folder is needed. The templates themselves are stored in the database, so every database backup includes them.

**Items:** A table row with `%T_ITEM_NAME%` and `%T_ITEM_PRICE%` is repeated for each extra and for the tourist tax. If there are no items, it is left out. The tourist tax is shown in detail, with one row for each season and group of people, or combined in one row. If the total of the extras in the booking differs from the individual extras, the row “Adjustment of extras” makes up for it.

**Optional text:** Text in curly brackets is left out if a variable in it is empty or 0. Example: `{The balance of %T_PAYMENT_AMOUNT_2% is due later.}` The text must be in one paragraph.

**Dates:** Each date variable can have its own format, with d for day, m for month and Y for year. For example `%T_START_DATE:d/m/Y%` gives 01/05/2027.

**File name:** It consists of text and variables. For example `%T_START_DATE:Y.m.d%-%T_END_DATE:Y.m.d% %T_INITIAL%%T_SURNAME% %T_BOOKING_DATE:d.m.Y%` gives `2027.05.01-2027.05.08 J.Smith 12.01.2027.odt`. Characters that are not allowed in file names are left out, and a slash becomes a hyphen.

### More list functions

- Filter by status, unit, period and search term.
- **Copy as new booking** for returning guests.
- **Export** as a CSV file.
- The notifier can set provisional bookings to Inactive once they are older than a set number of days (Configuration → Booking Options, “Days to keep provisional bookings”).

## Online booking and payment

Guests can book and pay for a unit directly on the website if the payment component **Payage** (4.00 or later) is installed and the unit is marked “bookable online”. Without Payage only enquiries are possible.

### What the guest does

1. Choose unit, arrival, departure and number of guests; Rentalot Plus checks availability and minimum and maximum stay.
2. Choose extras; the price is calculated immediately with extras, discounts, voucher and tourist tax.
3. Enter contact details and accept the terms and conditions.
4. Make the first payment through Payage (for example PayPal or bank transfer).
5. After paying, the guest lands on the “Post Payment” page and receives a confirmation email.

The booking is only created when Payage reports the payment. Its status follows **Configuration → Booking Options**: one status for completed payments and one for pending payments, for example bank transfers.

### Booking options

| Setting | Effect |
| --- | --- |
| Force arrival / departure date | Bookings must start or end at the boundaries of price periods, for example on Saturdays. |
| Include babies in occupancy | Whether babies count towards the maximum occupancy. |
| Minimum days in advance | How many days before arrival online bookings are accepted. |
| Days to keep provisional bookings | After this many days provisional bookings are set to Inactive; 0 = never. |
| Account group, payment button layout | Which Payage accounts are offered and how the buttons are shown. |
| Booking form | Which fields are shown and which are required: salutation, guests, phone, mobile, address, country, special requests, lead source. |
| Terms and conditions | As a text template or as a link. |
| Document folder | Where the booking documents are stored (chapter “Bookings”). New installations use a folder with a random name. |

### Payment schedule

**Configuration → Payment Schedule** defines how the total is split into up to four payments. Each payment is a percentage, a fixed amount or the balance, due immediately, a number of days or weeks before arrival, or after booking. The deposit is spread over all payments or collected with the first or last.

Example: 20 % immediately, the balance 30 days before arrival.

### My Booking

On the “My Booking” page a guest sees the status of the booking, outstanding payments and their documents through a personal link, and can make further payments there directly. Whether inactive bookings may open the page is set in the booking options.

## On the website

Calendars, prices and forms reach the website in two ways: as Joomla menu items of their own, or through the Multi-View plugin inside an article.

### Menu items

In Joomla under **Menus → New menu item → Rentalot Plus** these types are available. Each has a heading and texts above and below; calendars can be limited to one unit and one period.

| Menu item | Content |
| --- | --- |
| Daily Availability | Monthly calendar with free and booked days, optionally with prices and changeover days |
| Classic Availability | Table of the price periods with status and price |
| Block Availability | The price periods of a unit as tiles with status and price |
| Check Availability | The guest enters dates and learns whether the unit is free and what it costs |
| Unit Search | Search for free units by period, guests and attributes |
| Enquiry Page | Enquiry form |
| Online Booking | Booking form with payment |
| My Booking | The guest’s page for their booking |
| Post Payment | Landing page after online payment |
| Housekeeping Schedule | Arrivals, departures and changeover days per unit for the cleaners |

How the calendars look is set under **Configuration → Availability Options**: layout (full width, scrolling, one month with a selector), key, tooltips, prices, changeover days, “Book now” and “Enquire” buttons, maximum number of months, and texts for the statuses. In the daily calendar each day’s status is also given as text, so that screen readers can read it out.

### Multi-View plugin

The content plugin [Rentalot Plus Multi-View](https://github.com/SvenPausH/Rentalotplus-Multiview-Plugin) replaces placeholders in articles with views of the component:

```
{rentalot_plus view=daily unit_id=1 max_months=18}
{rentalot_plus view=prices unit_id=1 extra_id=5 show_selectors=no}
{rentalot_plus view=extras heading_level=2}
```

Available views include `daily`, `classic`, `block`, `prices`, `extras`, `check`, `search`, `enquiry`, `map`, `key` and `buttons`, plus single details of a unit such as name, short and long description and occupancy. The plugin’s README describes all parameters.

The price table (`view=prices`) is calculated from the stored prices on every page view. It shows season, period, minimum nights, the price for the minimum stay including mandatory extras, and the price per extra night. Past periods are hidden. `heading_level` fits the extras heading into the article’s outline.

## Text templates

All emails and many texts on the website come from templates, edited under **Configuration → Text Templates**. Placeholders such as `%T_NAME%` are replaced with the booking’s data when sending.

### Template types

| Type | Used for | Examples |
| --- | --- | --- |
| System email to user | Automatic emails to guests | User enquiry email, booking email to client, payment due email to client, arrival and departure emails |
| System email to admin | Automatic emails to you | Admin enquiry email, booking email to admin, double booking, subsequent payment |
| User Email | Your own emails, sent from a booking | Booking confirmation, payment reminder, arrival information |
| Text with variables | Website texts with booking data | Enquiry acknowledgement text, post payment text |
| Text | Fixed texts without placeholders | Pre payment text, failed payment text |
| My Booking Template | Documents created on saving for “My Booking” | Invoice, booking confirmation as a document |

**New** creates user emails and “My Booking” templates. All others are system templates: Rentalot Plus uses them for a particular event, their name is fixed, and they cannot be deleted, only edited. Terms and conditions and the privacy policy use a template you have created yourself.

On a multilingual website, every template has subject and text in each language; the guest receives the language of their booking.

### Placeholders

**Overview with real values:** Rentalot Plus comes with the user email **Variable overview**. Select it in a booking under **Email** and it shows each variable with an explanation and its result for this booking. It is for reference only, not for sending to guests. If you delete it, an update does not create it again. If you change it, it stays as it is.

With an exclamation mark, a variable is not replaced: `%!T_NAME%` shows the text `%T_NAME%`.

When editing a template with variables, Rentalot Plus shows the list of all placeholders. The most important:

| Group | Placeholders |
| --- | --- |
| Guest | `%T_ANREDE%`, `%T_SALUTATION%`, `%T_FORENAMES%`, `%T_SURNAME%`, `%T_NAME%`, `%T_EMAIL%`, `%T_HOME_PHONE%`, `%T_MOBILE_PHONE%`, `%T_ADDRESS%`, `%T_CITY%`, `%T_POSTCODE%`, `%T_COUNTRY%` |
| Stay | `%T_UNIT_NAME%`, `%T_START_DATE%`, `%T_START_DAY%`, `%T_END_DATE%`, `%T_END_DAY%`, `%T_NIGHTS%`, `%T_NUM_PEOPLE%`, `%T_NUM_ADULTS%`, `%T_NUM_REDUCED%`, `%T_NUM_CHILDREN%`, `%T_NUM_BABIES%`, `%T_GUESTS%`, `%T_NIGHT_PRICE%`, `%T_B_REF%`, `%T_BOOKING_DATE%` |
| Prices | `%T_BASE_PRICE%`, `%T_EXTRAS%`, `%T_EXTRAS_PRICE%`, `%T_DISCOUNT%`, `%T_TOURIST_TAX%`, `%T_DEPOSIT%`, `%T_TOTAL_PRICE%`, `%T_TOTAL_COST%`, net and tax amounts (`%T_TOTAL_NET%`, `%T_TOTAL_TAX%` …) |
| Payments | `%T_PAYMENT_DATE_1%` to `_4%`, `%T_PAYMENT_AMOUNT_1%` to `_4%`, `%T_AMOUNT_PAID%`, `%T_AMOUNT_DUE%`, `%T_TOTAL_DUE%`, `%T_TOTAL_DUE_NOW%`, `%T_DATE_DUE%`, `%T_PAYMENT_LINK%` |
| Other | `%T_MYBOOKING_LINK%`, `%T_SITE_NAME%`, `%T_SITE_URL%`, `%T_DATE_TODAY%`, `%T_LEAD_SOURCE%`, `%T_VOUCHER_CODE%`, `%T_UDF1%` to `%T_UDF5%`, `%T_UDL1%`, `%T_B_NOTES%` |

`%T_ANREDE%` is meant for German letters: it gives “Sehr geehrter” when the salutation is “Herr”, otherwise “Sehr geehrte”. Combined as `%T_ANREDE% %T_SALUTATION%` it produces, for example, “Sehr geehrter Herr Müller”.

**List of costs:** A table row with `%T_ITEM_NAME%` and `%T_ITEM_PRICE%` is repeated for each extra and for the tourist tax, as in the ODT templates. If there are no items, it is left out. The rent, the deposit and the totals are separate rows of the same table, so that all amounts are aligned:

| Text | Amount |
| --- | --- |
| Rent (`%T_NIGHTS%` nights) | `%T_BASE_PRICE%` |
| `%T_ITEM_NAME%` | `%T_ITEM_PRICE%` |
| Deposit | `%T_DEPOSIT%` |
| Total | `%T_TOTAL_COST%` |

### Automatic sending

Enquiry and booking emails go out immediately when the event happens. Reminders before arrival, after departure and for payments due are sent by the **Notifier** (chapter “Configuration”). Every email sent is recorded with its text in the system log.

## Booking Synchronisation

The **Booking Synchronisation** menu connects Rentalot Plus with other systems. There are three kinds of task: iCal import fetches occupancy from booking portals, iCal export publishes your own occupancy as a calendar, and the CardDAV address book provides your guests for phones and Fritzbox routers.

### iCal import

An import regularly reads a portal’s iCal address (for example Booking.com or Airbnb) and creates bookings from it, so that those days are booked on your own website.

| Field | Meaning |
| --- | --- |
| Import URL, timeout | The portal’s iCal address and how long to wait for its server. |
| Unit | The unit the occupancy belongs to, or “from iCal LOCATION” if the calendar names the unit in its LOCATION field. |
| Guest name | Where the name comes from: SUMMARY, DESCRIPTION, PRODID, the task name, or “Imported”. |
| Filter text | Text removed from the name, or a regular expression whose capture group provides the name. |
| Ignore | Entries with this text are not imported. |
| Delete bookings before synchronising | Whether previously imported bookings are deleted first, for example all future ones of the unit. |
| Multi-day consolidation | Combine consecutive entries into one booking. |
| Lead source | The lead source given to imported bookings. |

Filter examples: the filter text ` Reserved -  ` removes that prefix from “Reserved - Meier”. The expression `/Guest: (.*)/` extracts “Meier” from “Guest: Meier”; a filter is treated as a regular expression when it starts with `/`. Ignore with `Not available` skips a portal’s blocked days.

**Preview** shows what would be imported, **Import now** runs the import immediately, **Download** saves the file read. Automatically, the import runs through the notifier and before availability checks, at most once a minute. On errors the task is marked red in the list and the administrator is informed by email.

### iCal export

An export publishes the occupancy as an iCal address for portals, Google Calendar, Outlook or EGroupware to subscribe to. After saving, the address is shown for copying; a secret key in the address protects it.

| Field | Meaning |
| --- | --- |
| Guest name | Full name, initials or booking reference. |
| Date | Whole days, with check-in and check-out time, or whole days including the departure day. |
| Description | Booking status, a text template with placeholders, or none. |
| Units, include status | Which units and booking statuses are exported. |
| Include bookings | All, or only those made by Rentalot Plus, so that imported portal bookings are not sent back. |

### CardDAV address book

The address book provides current and future guests to a Fritzbox, an iPhone, Android with DAVx5 or Thunderbird. A caller is then recognised by name, and their number is quickly at hand. The address book is read-only; changes from devices are refused.

**Setting up:**

1. In the list choose **CardDAV address book**, enter a name, set it to “Published” and save.
2. Rentalot Plus generates a user name and a 20-character password. The password is shown only once; copy it now.
3. Enter the CardDAV address, user name and password in the device. On a Fritzbox: Telephony → Telephone Book → New Telephone Book → online provider → CardDAV provider.

| Field | Meaning |
| --- | --- |
| Units, status, include bookings | Which bookings go into the address book, as with the iCal export. Default: Provisional, Booked and Completed. |
| Lead time | All future bookings, or only from 7 to 365 days before arrival. |
| Keep after departure | How long a guest stays after departure: until the day of departure, 1 to 52 weeks, or never remove. Default: 2 weeks. |
| User name | Generated and can be changed; each address book needs its own. |
| CardDAV address | The same for all address books: `…/index.php?option=com_rentalotplus&task=carddav`. The user name decides which address book is delivered. |

Each booking becomes one contact with first name, last name, email, phone and mobile. Blocked periods and bookings without phone and email are left out. Numbers are converted to the +49… format; anything that cannot be converted is shown in red in the **Preview** and left out.

**New password** generates a new password; the old one stops working immediately. A separate address book with its own login can be created for each device, so a lost device can be locked out on its own.

If the login window keeps coming back during setup, the web server does not pass the login on to PHP. Then add these lines to the `.htaccess` in the Joomla root folder:

```
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
```

## Reports

The **Reports** menu summarises bookings, payments and figures. Most reports can be filtered by period, unit and status.

| Report | Content |
| --- | --- |
| Booking Overview | Calendar of all units with their bookings |
| Payments Due Report | Which payments are due when and which are paid |
| Financial Report | Total cost and revenue per booking, converted to the base currency. Tourist tax has its own column and does not count as profit. The totals row covers the whole selected period. |
| Lead Source Report | Which lead sources led to which bookings and revenue |
| Schedule Report | Housekeeping schedule with booking details, requested extras and departure information, with or without guest data |
| Housekeeping report | Bookings of a period with the extras marked for this report as columns |
| Financial Bar Chart | Revenue per year, without tourist tax. With several units, each unit has its own bar in each year. A booking counts in the year in which it starts. |
| Extras Bar Chart | Booked extras compared |
| Lead Source Pie Chart | Share of the lead sources in the bookings |
| Daily Stats Chart | Calendar views per unit, when daily statistics are switched on |

### Housekeeping report

The housekeeping report is meant as an overview to pass on to the cleaners. The “People” column adds up the adults, children and babies of the booking. Which extras appear as columns is set on the extra under “Show in housekeeping report”: with the quantity or just as an “X”.

Clicking the booking reference colours the whole row: first as new or changed, then as cancelled, then without colour again. Clicking another field colours only that field. This marks changes since the last list before it is sent.

## Configuration

The **Configuration** page leads to all settings. Areas that belong to a chapter are described there; the others are covered here.

| Area | Described in |
| --- | --- |
| Units, Unit Attributes | Units and attributes |
| Extras, Discounts, Discount Vouchers, Tax | Extras, discounts, taxes and tourist tax |
| Enquiry Options | Enquiries |
| Booking Options, Payment Schedule | Online booking and payment |
| Availability Options | On the website |
| Text Templates | Text templates |
| CSS Files | Styling with CSS |
| Data Retention | Privacy and data retention |

### General Configuration

- **Names:** what units and extras are called on the website, such as “holiday home” and “additional services”, in every language.
- **Email:** recipient of admin emails, a copy (cc), the date format in emails and the language of admin emails.
- **Dates:** type and colour of the date picker, date formats for website and back end, first day of the week and time zone.
- **Country calling code:** for phone numbers without “+” or “00”, default 49 for Germany (chapter “Bookings”).
- **Other:** CSS class for buttons, how long daily statistics are kept, whether the website is visible only to logged-in users, and the export file format (CSV or TSV).
- **Calendar acceleration:** the availability calendar then reads from an intermediate table filled by a stored procedure in the database, which is much faster. Rentalot Plus checks whether the database server allows this when it is switched on and can measure the speed gain. An hourly MySQL event updates the intermediate table. If the server does not allow events, the calendar updates it when it is shown and the table is older than 60 minutes. New bookings therefore appear in the calendar within an hour. With the option “Rebuild immediately after changes”, the table is also rebuilt after every save or delete of bookings and prices in the back end. This can make saving slower; if PHP runs as FastCGI (PHP-FPM) or under LiteSpeed, it happens in the background.
- **Updates:** the update channel sets which versions Joomla offers under **System → Update → Extensions**. “Stable versions only” is the default. With “Test versions”, Rentalot Plus adds a second update source to Joomla, which then offers the latest version of either kind. Switching back removes the second source. A test version that is already installed stays until the next stable version is released.

### Notifier

The notifier works in the background. It is triggered by page views of the website or the back end; no cron job is needed. Without an admin email address under General Configuration it stops.

- **Hourly:** fetch iCal imports.
- **Daily:** send payment, arrival and departure reminders to guests and admin, each with a configurable number of days before; update exchange rates; apply the data retention rules; set provisional bookings older than “Days to keep provisional bookings” to Inactive and inform the admin by email.

It can also be started by hand with **Run now** in the system log.

### User Defined Fields

Five text fields and one list field add your own questions to enquiries and bookings, such as “Number of dogs” or “Do you need towels?”. Each field has a label and a setting for where it appears: not shown, admin only, in enquiries, in bookings, or in both, each optional or required. The list field takes its choices as a comma-separated list.

### Map Options

Units can be shown on a Google or Mapbox map. Settings are the API key, size, zoom, map centre, and whether prices and an enquiry or availability button appear.

### Currencies

Each currency has a code, name, symbol, number format and rounding. An underscore in the symbol stands for a space: “\_€” gives “1.234,56 €”. The base currency is the one prices are stored in. Other currencies are converted with a rate that can be updated automatically with an Open Exchange Rates app ID. An adjustment factor optionally adds a margin to the daily rate.

### Lead Sources and Countries

**Lead Sources** are the ways guests come to you, such as your own website, returning guest or a portal. Each lead source has a price tariff (chapter “Prices”) and feeds the lead source report. **Countries** is the list for the country field, with ISO codes.

### Import

Imports data from the free predecessor Rentalot.

## Backup, log and trace

Three tools help with backups and troubleshooting: Import/Export for the data, the system log for events, and the trace for technical details.

### Import/Export

Under **Import/Export** the data is saved as an SQL file or loaded back. The areas to export can be chosen:

| Area | Content |
| --- | --- |
| Rental data | Units, attributes, bookings, enquiries, extras, lead sources, currencies, countries, vouchers, synchronisation tasks (iCal and CardDAV), settings and templates |
| Prices | All price periods |
| System log | All log entries |
| Daily statistics | Calendar views |
| Payage accounts, Payage payments | Data of the payment component; empty without Payage |

The import replaces the existing data of the areas it contains. It is meant for moving to another website or restoring a backup. It does not replace a backup of the whole Joomla database, for example with a backup extension.

### System log

The **System Log** records all important events: emails sent and failed, with their text, iCal imports with their changes, notifier runs, exchange rates and database errors. **Run now** starts the notifier by hand. Data retention deletes old entries.

### Trace

The trace writes every call of the component with technical details to a file in the folder `components/com_rentalotplus/`. Its name has the form `trace_<32 random characters>.txt` and is created anew each time the trace is switched on. The file contains versions, settings, database queries, CardDAV requests and their answers. It also records how long each back-end task and each rebuild of the calendar intermediate table takes (lines starting with “Timing”).

On the **About** page, the **On** and **Off** buttons switch the trace on and off; the **Trace File** link opens the file. Switching off deletes all trace files.

**Caution:** while the trace is running, anyone who knows the file name can read the file, and it may contain guest data. The random name is practically impossible to guess, but do not pass the link on. Switch the trace on only for troubleshooting and switch it off again straight away.

## Styling with CSS

The look of calendars, forms and tables on the website is controlled by CSS files managed under **Configuration → CSS Files**.

### Order of the CSS files

On the website, Rentalot Plus always loads the files in this order:

1. `rp_datepicker.css`: the look of the date picker. It is a separate file because the back end needs it too.
2. `rentalotplus_base.css`: the basic styling for everything else.
3. The **active CSS file**: exactly one, selected in the list of CSS files. The colour schemes blue, brown, dark and green are included.

For the same selector, the file loaded last wins, so the active file takes precedence over the defaults. It only needs to contain the rules that should look different; everything else comes from the basic styling. New defaults in an update therefore take effect by themselves, even if you use a file of your own.

### Creating your own CSS file

1. Under **Configuration → CSS Files**, select one of the colour schemes, choose **Copy** and give the copy a name of its own.
2. Open the copy and keep or add only the rules that should be different.
3. Click the star to make the copy the active file.

Example for your own colour of the date picker and of the confirmation after an enquiry:

```
.rp-dp {--rp-dp-head:#0a7d6c; --rp-dp-accent:#0a7d6c}
.rp_anfrage_ok {border-color:#0a7d6c}
```

### Protected files

`rentalotplus_base.css`, `rp_datepicker.css` and the four colour schemes belong to Rentalot Plus. They cannot be edited or deleted in the back end; the Delete button stays grey while one of them is selected. If you delete your own active file, only the basic styling applies again.

Your own changes belong in a file of your own, not in the included files and not in the template’s CSS: an update overwrites the included files, and template CSS is lost when the template changes.

The component’s CSS classes start with these prefixes:

| Prefix | Area |
| --- | --- |
| `rp_` | General, such as buttons and forms |
| `rpc_` | Classic availability table |
| `rpd_` | Daily calendar |
| `rpe_` | Extras |
| `rpp_` | Price table |
| `rp-dp` | Date picker |

The button class can be changed under General Configuration, for example to use the template’s button classes.

## Privacy and data retention

Rentalot Plus stores guests’ personal data: names, addresses, email addresses, phone numbers and messages. **Configuration → Data Retention** sets how long it is kept. This chapter is not legal advice.

### Retention periods

All periods are given in days; 0 means nothing is deleted. The notifier applies them once a day.

| Setting | Effect |
| --- | --- |
| Anonymise completed bookings after | Applies to completed and inactive bookings, counted from the departure date. First and last name are shortened to the initial; street, postcode, email and phone numbers are cleared. Period, town and amounts stay for reports. |
| Delete completed bookings after | Completed and inactive bookings are deleted entirely, counted from the departure date. |
| Delete booking documents after | Files from “My Booking” are deleted. |
| Anonymise enquiries after, delete enquiries after | The same for enquiries, counted from the day of the enquiry. Anonymising also clears the message and the user defined text fields, because they often contain addresses. |
| Delete past prices after | Old price periods are removed. |
| Delete log entries after | Old system log entries, which also contain email texts, are deleted. |

Legal retention obligations, for example for invoices, must be considered when choosing the periods.

### Other places with guest data

- **Enquiry form:** the link to the privacy policy is set under Enquiry Options.
- **CardDAV address book:** guests’ contact details are also stored on the connected devices. “Keep after departure” decides when they disappear there. The password is stored only in encrypted form.
- **iCal export:** with “Guest name: initials” or “booking reference” no full name leaves the website.
- **Trace:** the trace file may contain guest data and can be read by anyone with its random name while the trace is running.
- **Backups:** export files contain all data and should be kept safe.

## Troubleshooting

Most problems can be narrowed down with the system log and the trace. This table lists common cases and their cause.

| Problem | Cause and solution |
| --- | --- |
| A period cannot be booked in the calendar | A price is missing for those days or is unpublished. Use **Check missing days** in the price list. |
| Guests receive no emails | Check Joomla’s mail settings (System → Global Configuration → Server). Failed emails are listed with the error message in the system log. |
| No reminders, no imports | Is the notifier switched on? Is an admin email address entered under General Configuration? Look for the last run in the system log. |
| iCal import marked red | The error message is on the task’s edit page. Often the portal’s address has expired or the timeout is too short. |
| Calendar loads slowly | Switch on calendar acceleration (General Configuration) if the database server allows it. |
| Saving a booking fails with a phone number message | The field does not contain a valid number. Enter it as +49 171 1234567 or clear it. |
| CardDAV: the login window keeps coming back | The web server does not pass the login on to PHP. Add the lines from the chapter “Booking Synchronisation” to the `.htaccess`. |
| CardDAV: the Fritzbox phone book stays empty | Is the address book published? Does the **Preview** show guests? Look for lines with “CardDAV” in the trace. The Fritzbox does not always accept changed login details; then delete the phone book in the Fritzbox and create it again. |
| Error messages after an update | First reload the page and clear Joomla’s cache. If the error remains, switch on the trace and repeat the steps. |

Bugs and suggestions are welcome as [issues on GitHub](https://github.com/SvenPausH/Rentalotplus/issues). Please include the Rentalot Plus, Joomla and PHP versions and an extract from the trace without guest data.
