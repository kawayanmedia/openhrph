import {execFileSync} from 'node:child_process';

export const defaultBaseUrl = process.env.APP_URL ?? process.env.E2E_BASE_URL ?? 'https://openhrph.test';

export const tutorialPassword = process.env.E2E_PASSWORD ?? 'E2ePassword!2345';

export function assertLocalBaseUrl(baseUrl) {
  const {hostname} = new URL(baseUrl);
  const isLocal = hostname === 'localhost'
    || hostname === '127.0.0.1'
    || hostname === '::1'
    || hostname.endsWith('.test');

  if (!isLocal) {
    throw new Error(`Tutorials may only be rendered against a local app, not ${hostname}.`);
  }
}

export function run(command, args, options = {}) {
  return execFileSync(command, args, {
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe'],
    ...options,
  });
}

export async function expectVisible(locator, description) {
  try {
    await locator.first().waitFor({state: 'visible', timeout: 15_000});
  } catch (error) {
    throw new Error(`Expected ${description} to be visible.`, {cause: error});
  }
}

export async function expectBodyToContain(page, text, description = text) {
  try {
    await page.waitForFunction((expected) => document.body.innerText.includes(expected), text, {
      timeout: 15_000,
    });
  } catch (error) {
    throw new Error(`Expected the page to contain ${description}.`, {cause: error});
  }
}

export async function loginAdmin(page, context, attendance = false) {
  const account = attendance
    ? context.fixtures.attendance.admin
    : {email: context.fixtures.user, password: tutorialPassword};
  const expectedName = attendance ? 'E2E Attendance Admin' : 'E2E Admin';

  await page.goto(`${context.baseUrl}/app/login`);
  await page.fill('#email', account.email);
  await page.fill('#password', account.password);
  await page.getByRole('button', {name: 'Sign in'}).click();
  await page.waitForURL(/\/app\/dashboard/);
  await expectVisible(page.getByRole('heading', {name: 'Dashboard'}), 'the admin dashboard');
  await expectVisible(page.getByText(expectedName, {exact: true}), `the signed-in user ${expectedName}`);
}

export async function loginPortal(page, context, employee) {
  await page.goto(`${context.baseUrl}/portal/login`);
  await page.fill('#email', employee.email);
  await page.fill('#password', employee.password);
  await page.getByRole('button', {name: 'Sign in'}).click();
  await page.waitForURL(/\/portal\/dashboard/);
  await expectVisible(page.getByText(employee.name, {exact: true}), `the signed-in employee ${employee.name}`);
}

export async function signInAsAdmin(page, context, attendance = false) {
  await page.context().clearCookies();
  await page.setExtraHTTPHeaders({});
  await loginAdmin(page, context, attendance);
}

export function isoDate(date) {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

export function weekdays(from, to) {
  const dates = [];
  const cursor = new Date(`${from}T00:00:00Z`);
  const end = new Date(`${to}T00:00:00Z`);

  while (cursor <= end) {
    if (cursor.getUTCDay() !== 0 && cursor.getUTCDay() !== 6) {
      dates.push(cursor.toISOString().slice(0, 10));
    }

    cursor.setUTCDate(cursor.getUTCDate() + 1);
  }

  return dates;
}

export function manilaMoment(date, time) {
  return `${date}T${time}:00+08:00`;
}

export async function prepareAttendance(page, context) {
  const {employees, period} = context.fixtures.attendance;
  const dates = weekdays(period.from, period.to);

  if (dates.length < employees.length) {
    throw new Error('The attendance fixture period does not contain enough weekdays.');
  }

  for (const [index, employee] of employees.entries()) {
    await page.context().clearCookies();
    await page.setExtraHTTPHeaders({'X-E2E-Now': manilaMoment(dates[index], employee.time_in)});
    await loginPortal(page, context, employee);
    await page.goto(`${context.baseUrl}/portal/timesheet`);
    await expectVisible(page.getByRole('heading', {name: 'My Timesheet'}), 'the employee timesheet');

    await page.getByRole('button', {name: 'Time In'}).click();
    await expectBodyToContain(page, 'Time in recorded at', 'the time-in confirmation');

    let timeOutDate = dates[index];
    if (employee.time_out < employee.time_in) {
      const nextDate = new Date(`${dates[index]}T00:00:00Z`);
      nextDate.setUTCDate(nextDate.getUTCDate() + 1);
      timeOutDate = nextDate.toISOString().slice(0, 10);
    }

    await page.setExtraHTTPHeaders({'X-E2E-Now': manilaMoment(timeOutDate, employee.time_out)});
    await page.getByRole('button', {name: 'Time Out'}).click();
    await expectBodyToContain(page, 'Time out recorded at', 'the time-out confirmation');
  }

  await page.setExtraHTTPHeaders({});
}

export async function prepareApprovedPayroll(page, context, payrollId, attendance = false) {
  await signInAsAdmin(page, context, attendance);
  await page.goto(`${context.baseUrl}/app/payroll/${payrollId}`);
  await expectVisible(page.getByRole('heading', {name: `Payroll #${payrollId}`}), `payroll ${payrollId}`);

  if (await page.getByRole('button', {name: 'Process payroll'}).count() > 0) {
    const attendanceOverride = page.getByPlaceholder('Attendance override reason');
    if (await attendanceOverride.count() > 0 && await attendanceOverride.isVisible()) {
      await attendanceOverride.fill('Synthetic tutorial attendance preparation');
    }

    page.once('dialog', (dialog) => dialog.accept());
    await page.getByRole('button', {name: 'Process payroll'}).click();
  }

  await expectVisible(page.getByRole('button', {name: 'Mark reviewed'}), 'the payroll review action');
  await page.getByPlaceholder('Review note (optional)').fill('Prepared for the synthetic tutorial');
  await page.getByRole('button', {name: 'Mark reviewed'}).click();
  await expectVisible(page.getByText('Payroll marked as reviewed.'), 'the payroll review confirmation');

  const approvalReason = page.getByPlaceholder(/Approval override reason/);
  if (await approvalReason.count() > 0 && await approvalReason.isVisible()) {
    await approvalReason.fill('Single-admin synthetic tutorial payroll');
  }

  page.once('dialog', (dialog) => dialog.accept());
  await page.getByRole('button', {name: 'Approve & lock'}).click();
  await expectVisible(page.getByText('Payroll approved and locked.'), 'the payroll approval confirmation');
}

export async function downloadFrom(page, locator, description) {
  const [download] = await Promise.all([
    page.waitForEvent('download'),
    locator.click(),
  ]);

  if (!download.suggestedFilename()) {
    throw new Error(`${description} did not produce a named download.`);
  }

  return download.suggestedFilename();
}

export function nextWeekday() {
  const date = new Date();
  date.setDate(date.getDate() + 1);

  while (date.getDay() === 0 || date.getDay() === 6) {
    date.setDate(date.getDate() + 1);
  }

  return isoDate(date);
}
