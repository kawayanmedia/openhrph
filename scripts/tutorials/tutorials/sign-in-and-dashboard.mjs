import {expectBodyToContain, expectVisible, loginAdmin} from '../lib/common.mjs';

export default {
  meta: {
    slug: 'sign-in-and-dashboard',
    title: 'Sign in and explore the dashboard',
  },
  async start(page, context) {
    await page.goto(`${context.baseUrl}/app/login`);
    await expectVisible(page.locator('#email'), 'the admin sign-in form');
  },
  chapters: [
    {
      title: 'Sign in',
      narration: 'Sign in to the OpenHR PH admin workspace with your organization account.',
      async run(page, context) {
        await loginAdmin(page, context);
        await page.waitForTimeout(800);
      },
    },
    {
      title: 'Dashboard overview',
      narration: 'The dashboard brings together workforce totals, payroll readiness, and recent activity for the active company.',
      async run(page) {
        await expectVisible(page.getByRole('heading', {name: 'Dashboard'}), 'the dashboard heading');
        await page.locator('main').scrollIntoViewIfNeeded();
        await page.waitForTimeout(800);
      },
    },
    {
      title: 'Navigate the sidebar',
      narration: 'Use the sidebar to move between employee records, time and attendance, payroll, and reports.',
      async run(page, context) {
        await page.getByRole('link', {name: 'Employee', exact: true}).click();
        await page.waitForURL(/\/app\/resources\/employee/);
        await expectVisible(page.getByRole('link', {name: 'Create Employee'}), 'the Employees page');
        await expectBodyToContain(page, 'Employee Number', 'the employee list columns');
      },
    },
  ],
};
