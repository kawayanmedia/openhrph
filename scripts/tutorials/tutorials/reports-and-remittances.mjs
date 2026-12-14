import {
  downloadFrom,
  expectBodyToContain,
  expectVisible,
  loginAdmin,
  prepareApprovedPayroll,
} from '../lib/common.mjs';

export default {
  meta: {
    slug: 'reports-and-remittances',
    title: 'Export reports and review remittances',
  },
  async prepare(page, context) {
    await prepareApprovedPayroll(page, context, context.fixtures.payroll_id);
  },
  async start(page, context) {
    await loginAdmin(page, context);
  },
  chapters: [
    {
      title: 'Export the employee master file',
      narration: 'The Employee Master File is a filterable view of employee and employment details. Export the visible list as a CSV for reconciliation.',
      async run(page, context) {
        await page.goto(`${context.baseUrl}/app/reports/employee-master-file`);
        await expectVisible(page.getByRole('heading', {name: 'Employee master file'}), 'the Employee Master File report');
        await expectBodyToContain(page, 'E2E-0001', 'the synthetic employee record');
        await downloadFrom(page, page.getByRole('link', {name: 'Export CSV'}), 'The employee master CSV');
      },
    },
    {
      title: 'Download remittance working papers',
      narration: 'Choose the approved payroll in Government Remittances, review the agency totals, and download the available working papers.',
      async run(page, context) {
        await page.goto(`${context.baseUrl}/app/reports/remittances/${context.fixtures.payroll_id}`);
        await expectVisible(page.getByRole('heading', {name: 'Government remittances'}), 'the remittances report');
        await expectBodyToContain(page, 'Download all', 'the remittance download action');
        await downloadFrom(page, page.getByRole('link', {name: 'Download all'}), 'The remittance working papers');
      },
    },
    {
      title: 'Explore workforce analytics',
      narration: 'Workforce Analytics summarizes headcount and workforce activity so HR can review trends alongside the detailed reports.',
      async run(page, context) {
        await page.goto(`${context.baseUrl}/app/reports/workforce-analytics`);
        await expectVisible(page.getByRole('heading', {name: 'Workforce analytics'}), 'the Workforce Analytics report');
        await page.locator('main').scrollIntoViewIfNeeded();
        await page.waitForTimeout(800);
      },
    },
  ],
};
