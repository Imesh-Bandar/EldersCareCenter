const { chromium } = require("playwright-core");
const assert = require("node:assert/strict");
const base = "http://localhost:8888/suwasewana/public/";
(async () => {
  const browser = await chromium.launch({ channel: "chrome", headless: true });
  try {
    const page = await browser.newPage();
    page.setDefaultTimeout(4000);
    page.on("dialog", (d) => d.accept());
    page.on("pageerror", (e) => console.error(e));
    const click = async (text) =>
      page.getByText(text, { exact: true }).first().click();
    const fill = (key, value) =>
      page
        .locator("[name=" + key + "]")
        .first()
        .fill(value);
    const see = async (text) =>
      page
        .getByText(text, { exact: false })
        .filter({ visible: true })
        .first()
        .waitFor();
    async function login(user) {
      await page.goto(base + "?page=login");
      await fill("email", user + "@suwasewana.test");
      await fill("password", "12345678");
      await page.locator("button[value=login]").click();
      if (user === "admin")
        await page.locator("nav").getByText("Bookings").click();
      else await see("Hello,");
    }
    async function logout() {
      await click("Sign out");
    }
    async function size(width) {
      await page.setViewportSize({ width, height: 850 });
      await page.waitForTimeout(550);
      const overflow = await page.evaluate(
        () => document.documentElement.scrollWidth - innerWidth,
      );
      assert.equal(
        overflow,
        0,
        "Horizontal overflow at " + width + " on " + page.url(),
      );
    }
    await page.goto("http://localhost:8888/suwasewana/");
    await see("Care that feels");
    for (const width of [1366, 320, 390]) {
      await size(width);
      await page.screenshot({ path: "suwasewana-" + width + ".png" });
    }
    await page.locator(".card").nth(2).click();
    await click("Create a family account");
    const name = "Suwasewana QA " + Date.now();
    await fill("name", name);
    await fill("email", name.replaceAll(" ", "") + "@example.test");
    await fill("password", "TestVisits123");
    await page.locator("button[value=register]").click();
    await page.locator("#service").waitFor();
    assert.equal(await page.locator("#service").inputValue(), "3");
    await size(320);
    async function request(patient) {
      await page.locator("[name=slot]").selectOption({ index: 1 });
      await fill("patient", patient);
      await fill("phone", "0000000000");
      await fill("address", "QA Sample Lane");
      await click("Request visit ↗");
      await see(patient);
    }
    await fill("patient", name);
    await fill("phone", "123");
    await fill("address", "QA Sample Lane");
    await page.locator("[name=slot]").selectOption({ index: 1 });
    await click("Request visit ↗");
    await see("at least seven digits");
    assert.equal(await page.locator("[name=patient]").inputValue(), name);
    await request(name);
    await size(320);
    await click("Cancel visit");
    await click("Booking history");
    await page.locator(".pill.Cancelled").first().waitFor();
    await logout();
    console.log(
      "Registration, service selection, request and cancellation passed",
    );
    await size(1280);
    await login("family");
    async function book(service, patient) {
      await page.goto(base + "?page=book&service=" + service);
      await request(patient);
    }
    await book(3, name + " A");
    await book(4, name + " B");
    await book(2, name + " C");
    await logout();
    await login("admin");
    const visit = (s) =>
      page.locator(".visit,tbody tr").filter({ hasText: name + " " + s });
    const action = async (s, t) =>
      visit(s).getByRole("button", { name: t }).click();
    await action("A", "Confirm");
    await action("B", "Decline");
    await action("C", "Confirm");
    await action("C", "Cancel visit");
    await page.locator("nav").getByText("Services").click();
    await size(320);
    await logout();
    console.log("Admin decisions passed");
    await login("dev");
    await visit("A").waitFor();
    assert.equal(await visit("B").count(), 0);
    await size(320);
    await logout();
    await login("sara");
    assert.equal(await visit("A").count(), 0);
    await logout();
    await login("anika");
    await size(320);
    if (process.env.SUWASEWANA_PAST_TEST) {
      const past = page
        .locator(".visit")
        .filter({ hasText: "Suwasewana QA Past 729" });
      await past.getByText("Mark complete").click();
      await past.getByText(/Completed/).waitFor();
      console.log("Completion passed");
    }
    await click("Availability");
    const date = new Date(Date.now() + 11 * 86400000)
      .toISOString()
      .slice(0, 10);
    await fill("date", date);
    await page.locator("[name=hour]").selectOption("11");
    await click("Add one hour");
    await see("Availability added.");
    await logout();
    await login("family");
    await action("A", "Cancel visit");
    await click("Booking history");
    await visit("A")
      .getByText(/Cancelled/)
      .waitFor();
    await logout();
    console.log(
      "Caregiver isolation, publishing, confirmed cancellation passed",
    );
  } finally {
    await browser.close();
  }
})().catch((e) => {
  console.error(e);
  process.exitCode = 1;
});
