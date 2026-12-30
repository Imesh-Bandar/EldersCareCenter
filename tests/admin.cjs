const { chromium } = require("playwright-core");
const assert = require("node:assert/strict");
const path = require("node:path");
const url = "http://localhost:8888/suwasewana/public/";
(async () => {
  const browser = await chromium.launch({ channel: "chrome" });
  const page = await browser.newPage({
    viewport: { width: 1366, height: 850 },
  });
  const name = process.env.RESUME_SUWASEWANA_TEST || "Audit" + Date.now();
  console.log(name);
  page.setDefaultTimeout(3500);
  page.on("dialog", (d) => d.accept());
  page.on("pageerror", (e) => console.error(e));
  const input = (k) => page.locator('[name="' + k + '"]').first();
  const fill = (k, v) => input(k).fill(v);
  const click = (text) => page.getByText(text, { exact: true }).first().click();
  const row = () => page.locator("tbody tr").filter({ hasText: name }).first();
  const go = async (section) => {
    await page.locator("nav").getByText(section, { exact: true }).click();
  };
  const submit = async () => {
    await page.locator("button[value=save]").click();
    await page.getByText("Changes saved.").waitFor();
  };
  const upload = () =>
    input("photo").setInputFiles(
      path.join(__dirname, "../public/assets/1559839734-2b71ea197ec2.jpg"),
    );
  const mobile = async () => {
    await page.setViewportSize({ width: 360, height: 800 });
    await page.waitForTimeout(250);
    assert(
      await page.evaluate(
        () => document.documentElement.scrollWidth <= innerWidth,
      ),
    );
    await page.setViewportSize({ width: 1366, height: 850 });
  };
  try {
    await page.goto(url + "?page=login");
    await fill("email", "admin@suwasewana.test");
    await fill("password", "12345678");
    await page.locator("button[value=login]").click();
    await page.locator(".stats").waitFor();
    await page.waitForTimeout(300);
    await page.screenshot({ path: "overview.png" });
    await mobile();
    if (!process.env.RESUME_SUWASEWANA_TEST)
      for (const section of ["Users", "Services", "Caregivers", "Bookings"]) {
        await go(section);
        await page.locator(".heading .btn").click();
        await mobile();
        if (section !== "Bookings") await fill("name", name + section);
        if (["Users", "Caregivers"].includes(section)) {
          await fill("email", name + section + "@example.test");
          await fill("password", "Sample1234");
        }
        if (section === "Services") {
          await fill("description", "Sample description");
          await fill("rate", "1234");
          await input("photo").setInputFiles({
            name: "invalid.jpg",
            mimeType: "image/jpeg",
            buffer: Buffer.from("invalid"),
          });
          await page.locator("button[value=save]").click();
          await page.getByText(/16 megapixels/).waitFor();
        }
        if (section === "Caregivers") {
          await fill("specialty", "Home visits");
          await page
            .getByText(name + "Services", { exact: true })
            .locator("input")
            .check();
          await fill("starts", "2031-12-01T12:00");
        }
        if (section === "Bookings") {
          await input("family").selectOption({
            label: name + "Users · " + name + "Users@example.test",
          });
          await fill("patient", name + "Patient");
          await fill("phone", "0000000000");
          await fill("address", "Test address");
          await input("service").selectOption({
            label: name + "Services · Rs. 1234.00",
          });
          await input("slot").selectOption({
            value: await input("slot")
              .locator("option[data-services]:enabled")
              .first()
              .getAttribute("value"),
          });
        }
        await upload();
        await submit();
        await page.locator("#search").fill("nothing-matches-this-name");
        await page.getByText("No matching records.").waitFor();
        await page.locator("#search").fill(name);
        await row().locator("img").waitFor();
        assert(
          await row()
            .locator("img")
            .evaluate((img) => img.naturalWidth > 0),
        );
        const image = row().locator("img");
        const guest = await browser.newPage();
        const response = await guest.request.get(
          await image.evaluate((img) => img.src),
        );
        assert.equal(
          response.status(),
          ["Users", "Bookings"].includes(section) ? 404 : 200,
        );
        if (section === "Services" || section === "Caregivers") {
          await guest.goto(url);
          await guest.getByText(name + section, { exact: true }).waitFor();
        }
        await guest.close();
        await mobile();
        await row().getByText("Edit").click();
        if (section === "Users") await fill("password", "NewPassword123");
        if (section === "Services")
          await fill("description", "Revised description");
        if (section === "Caregivers") await fill("specialty", "Senior visits");
        if (section === "Bookings") await fill("notes", "Revised visit");
        await input("remove").check();
        await submit();
        assert.equal(await row().locator("img").count(), 0);
        console.log(
          section,
          "create, upload, access, edit and image removal passed",
        );
      }
    await go("Users");
    await row().getByText("Delete").click();
    await page.getByText(/linked bookings/).waitFor();
    await go("Bookings");
    await row().getByText("Confirm").click();
    await row().getByText("Confirmed", { exact: true }).waitFor();
    await page.locator("#filter").selectOption("Requested");
    await row().waitFor({ state: "hidden" });
    await page.locator("#filter").selectOption("Confirmed");
    await row().getByText("Cancel visit").click();
    await row().getByText("Cancelled", { exact: true }).waitFor();
    for (const section of ["Bookings", "Caregivers", "Services", "Users"]) {
      await go(section);
      await row().getByText("Delete").click();
      await page.getByText("Record deleted.").waitFor();
      assert.equal(await row().count(), 0);
    }
    await click("Sign out");
    await page.locator(".hero").waitFor();
    await page.goto(url + "?page=dashboard&area=users");
    await fill("email", "family@suwasewana.test");
    await fill("password", "12345678");
    await page.locator("button[value=login]").click();
    await page.goto(url + "?page=dashboard&area=users&id=0");
    await page.getByText("Family dashboard", { exact: true }).waitFor();
    assert.equal(await page.locator(".editor").count(), 0);
    console.log(
      "Linked record protection, confirmation, cancellation, deletion and logout passed",
    );
  } catch (e) {
    console.log((await page.locator("body").innerText()).slice(0, 550));
    throw e;
  } finally {
    await browser.close();
  }
})().catch((e) => {
  console.error(e);
  process.exitCode = 1;
});
