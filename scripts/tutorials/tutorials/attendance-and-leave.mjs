import {
  expectBodyToContain,
  expectVisible,
  loginAdmin,
  loginPortal,
  nextWeekday,
  prepareAttendance,
} from '../lib/common.mjs';

export default {
  meta: {
    slug: 'attendance-and-leave',
    title: 'Review attendance and approve leave',
  },
  async prepare(page, context) {
    await prepareAttendance(page, context);
  },
  async start(page, context) {
    await loginAdmin(page, context, true);
  },
  chapters: [
    {
      title: 'Review timesheets',
      narration: 'The Timesheet list brings daily attendance records together for review before payroll.',
      async run(page, context) {
        await page.goto(`${context.baseUrl}/app/resources/timesheet`);
        await expectBodyToContain(page, 'E2E-A-0001', 'the prepared attendance rows');
        await page.waitForTimeout(1_000);
      },
    },
    {
      title: 'File a leave request',
      narration: 'An employee can sign in to the portal, choose a leave type and date, add a reason, and submit a request.',
      async run(page, context) {
        await page.context().clearCookies();
        await page.setExtraHTTPHeaders({});
        const employee = context.fixtures.attendance.employees[0];
        await loginPortal(page, context, employee);
        await page.goto(`${context.baseUrl}/portal/leaves/create`);
        await expectVisible(page.locator('#country'), 'the leave type selector');

        const date = nextWeekday();
        await page.locator('#from').fill(date);
        await page.locator('#to').fill(date);
        await page.locator('input[wire\\:model\\.live="reason"]').fill('Tutorial leave request');
        await page.getByRole('button', {name: 'Apply'}).click();
        await page.waitForURL((url) => url.pathname === '/portal/leaves');
        await expectBodyToContain(page, 'Tutorial leave request', 'the submitted leave request');
      },
    },
    {
      title: 'Approve the request',
      narration: 'Back in the admin workspace, open Leave Requests, review the employee request, and approve it.',
      async run(page, context) {
        await page.context().clearCookies();
        await page.setExtraHTTPHeaders({});
        await loginAdmin(page, context, true);
        await page.goto(`${context.baseUrl}/app/resources/leave-request`);

        const requestRow = page.getByRole('row').filter({hasText: 'Tutorial leave request'}).first();
        await expectVisible(requestRow, 'the pending tutorial leave request');
        await requestRow.getByRole('button', {name: 'Approve Leave'}).click();
        const confirmation = page.locator('div.fixed.inset-0')
          .filter({hasText: 'Are you sure you want to approve this leave?'})
          .last();
        await expectVisible(confirmation, 'the leave approval confirmation');
        await confirmation.getByRole('button', {name: 'Approve Leave', exact: true}).click();
        await expectBodyToContain(page, 'Approved', 'the approved leave request status');
      },
    },
  ],
};
