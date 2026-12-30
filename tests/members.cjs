const { chromium } = require("playwright-core"),
  assert = require("node:assert/strict"),
  path = require("node:path");
const base = "http://localhost:8888/suwasewana/public/";
(async () => {
  const browser = await chromium.launch({ channel: "chrome" });
  let p;
  const field = (k) => p.locator('[name="' + k + '"]').first();
  const fill = (k, v) => field(k).fill(v);
  const nav = (label) =>
    p.locator("nav").getByText(label, { exact: true }).click();
  const click = (label) => p.getByText(label, { exact: true }).first().click();
  const see = (label) =>
    p
      .getByText(label, { exact: true })
      .filter({ visible: true })
      .first()
      .waitFor();
  const mobile = async () => {
    await p.setViewportSize({ width: 360, height: 800 });
    await p.waitForTimeout(300);
    assert(
      await p.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
      p.url(),
    );
    await p.setViewportSize({ width: 1366, height: 850 });
  };
  async function login(user, pass = "12345678") {
    p = await browser.newPage({ viewport: { width: 1366, height: 850 } });
    p.setDefaultTimeout(4000);
    p.on("dialog", (d) => d.accept());
    p.on("pageerror", console.error);
    await p.goto(base + "?page=login");
    await fill("email", user);
    await fill("password", pass);
    await p.locator("[value=login]").click();
    await p.locator(".stats").waitFor();
    await mobile();
    return p;
  }
  async function profile(isFamily) {
    await nav("My profile");
    await mobile();
    await fill("phone", "0000000000");
    await fill("address", "Test St");
    await fill("password", "NewTest987");
    await fill("repeat", "NewTest987");
    await fill("current", "12345678");
    await field("photo").setInputFiles(
      path.join(__dirname, "../public/assets/1559839734-2b71ea197ec2.jpg"),
    );
    await click("Save profile");
    await see("Profile saved.");
    const src = await p.locator("#preview").evaluate((img) => img.src);
    const guest = await browser.newPage();
    assert.equal((await guest.request.get(src)).status(), isFamily ? 404 : 200);
    assert.equal((await p.request.get(src)).status(), 200);
    await guest.close();
    await field("remove").check();
    await click("Save profile");
    await see("Profile saved.");
    assert.equal((await p.request.get(src)).status(), 404);
    await click("Sign out");
    return login(
      isFamily ? "member729@suwasewana.test" : "staff729@suwasewana.test",
      "NewTest987",
    );
  }
  try {
    await login("staff729@suwasewana.test");
    const staff = await profile(false);
    await nav("My visits");
    await click("Mark complete");
    await nav("Booking history");
    await see("Completed");
    await nav("Availability");
    await mobile();
    const add = async (h) => {
      await fill("date", "2032-05-23");
      await field("hour").selectOption(h);
      await click("Add one hour");
      await see("Availability added.");
    };
    await add("09");
    await add("10");
    await add("11");
    await p.locator("button[value=withdraw]").last().click();
    await see("Hour withdrawn.");
    console.log(
      "Caregiver profile, password, upload, completion, history and hours passed",
    );
    await login("member729@suwasewana.test");
    const family = await profile(true);
    await nav("Book a visit");
    await mobile();
    assert.equal(await field("phone").inputValue(), "0000000000");
    assert.equal(await field("address").inputValue(), "Test St");
    const opts = p.locator("option").filter({ hasText: "Care Test" });
    assert.equal(await opts.count(), 2);
    await field("slot").selectOption(await opts.first().getAttribute("value"));
    await fill("patient", "Scheduled Test");
    await click("Request visit ↗");
    await see("Visit requested.");
    await click("Visit details");
    await mobile();
    await field("slot").selectOption(await opts.first().getAttribute("value"));
    await click("Reschedule");
    await see("New time requested.");
    p = staff;
    await p.reload();
    await see("Reserved");
    assert.equal(await p.locator("button[value=withdraw]").count(), 1);
    console.log(
      "Family profile, booking, reserved hours and rescheduling passed",
    );
    await login("admin@suwasewana.test");
    await nav("Bookings");
    await p
      .locator("tr")
      .filter({ hasText: "Scheduled Test" })
      .getByText("Confirm", { exact: true })
      .click();
    await see("Visit updated.");
    p = staff;
    await nav("Overview");
    await p.waitForTimeout(350);
    await p.screenshot({ path: "staff.png" });
    await nav("My visits");
    await see("Confirmed");
    p = family;
    await nav("Overview");
    await p.waitForTimeout(350);
    await p.screenshot({ path: "family.png" });
    await nav("My visits");
    await click("Cancel visit");
    await nav("Booking history");
    await p.locator("#filter").selectOption("Cancelled");
    await see("Cancelled");
    await p.locator("#search").fill("absent");
    await see("No matching visits.");
    p = staff;
    await nav("Availability");
    assert.equal(await p.locator("button[value=withdraw]").count(), 2);
    await click("Sign out");
    await mobile();
    await p.waitForTimeout(600);
    assert((await p.title()).includes("Suwasewana"));
    console.log(
      "Approval, cancellation, filters, slot release and branding passed",
    );
  } catch (e) {
    console.log(p.url(), (await p.locator("body").innerText()).slice(0, 550));
    throw e;
  } finally {
    await browser.close();
  }
})().catch((e) => {
  console.error(e);
  process.exitCode = 1;
});
