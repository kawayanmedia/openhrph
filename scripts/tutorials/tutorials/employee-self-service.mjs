import {
  downloadFrom,
  expectBodyToContain,
  expectVisible,
  loginPortal,
  nextWeekday,
  prepareAttendance,
  prepareApprovedPayroll,
} from '../lib/common.mjs';

export default {
  meta: {
    slug: 'employee-self-service',
    title: 'Use the employee self-service portal',
  },
  async prepare(page, context) {
    await prepareAttendance(page, context);
    await prepareApprovedPayroll(
      page,
      context,
      context.fixtures.attendance.payroll_ids.first_half,
      true,
    );
  },
  async start(page, context) {
    await loginPortal(page, context, context.fixtures.attendance.employees[0]);
  },
  chapters: [
    {
      title: 'Sign in to the portal',
      narration: 'Employees sign in to their own portal account to review personal attendance, leave, and payroll information.',
      async run(page) {
        await expectVisible(page.getByRole('heading', {name: 'Dana'}), 'the employee portal welcome panel');
        await page.waitForTimeout(700);
      },
    },
    {
      title: 'Review attendance',
      narration: 'Open Attendance Report and choose a date range to review recorded workdays and punches.',
      async run(page, context) {
        const {period} = context.fixtures.attendance;
        await page.goto(`${context.baseUrl}/portal/attendance/report`);
        await expectVisible(page.locator('#from'), 'the attendance report start date');
        await page.locator('#from').fill(period.from);
        await page.locator('#to').fill(period.to);
        await page.getByRole('button', {name: 'Generate'}).click();
        await expectBodyToContain(page, 'Nov', 'the generated attendance report');
      },
    },
    {
      title: 'Open a payslip',
      narration: 'My Pay shows approved payroll history and a latest payslip. Download a payslip PDF from the protected employee portal.',
      async run(page, context) {
        await page.goto(`${context.baseUrl}/portal/payslips`);
        await expectVisible(page.getByRole('heading', {name: 'Latest payslip'}), 'the latest portal payslip');
        const filename = await downloadFrom(page, page.getByRole('link', {name: 'Download payslip'}), 'The employee payslip');
        if (!filename.toLowerCase().endsWith('.pdf')) {
          throw new Error(`Expected a payslip PDF, received ${filename}.`);
        }
      },
    },
    {
      title: 'Request a certificate of attendance',
      narration: 'From My Certificate of Attendance, add the date, time, and reason for a correction request, then submit it for HR review.',
      async run(page, context) {
        await page.goto(`${context.baseUrl}/portal/attendance`);
        await expectVisible(page.getByRole('link', {name: 'Add'}), 'the certificate request action');
        await page.getByRole('link', {name: 'Add'}).click();
        await page.waitForURL((url) => url.pathname === '/portal/attendance/create');
        const row = page.locator('form tbody tr').first();
        await expectVisible(row, 'a new certificate request row');
        await row.locator('input[type="text"]').fill('Tutorial certificate request');
        await row.locator('input[type="date"]').fill(nextWeekday());
        await row.locator('input[type="time"]').fill('08:00');
        await row.locator('select').nth(1).selectOption('0');
        await page.getByRole('button', {name: 'Submit'}).click();
        await page.waitForURL((url) => url.pathname === '/portal/attendance');
        await expectBodyToContain(page, 'Tutorial certificate request', 'the submitted certificate request');
      },
    },
  ],
};
