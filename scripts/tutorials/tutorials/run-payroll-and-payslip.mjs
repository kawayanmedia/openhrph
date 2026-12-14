import {
  downloadFrom,
  expectBodyToContain,
  expectVisible,
  loginAdmin,
} from '../lib/common.mjs';

export default {
  meta: {
    slug: 'run-payroll-and-payslip',
    title: 'Run payroll and open a payslip',
  },
  async start(page, context) {
    await loginAdmin(page, context);
    await page.goto(`${context.baseUrl}/app/payroll/${context.fixtures.payroll_id}`);
  },
  chapters: [
    {
      title: 'Open the payroll run',
      narration: 'Open the prepared payroll run and confirm the pay period and payroll group before reviewing its register.',
      async run(page, context) {
        await page.goto(`${context.baseUrl}/app/payroll/${context.fixtures.payroll_id}`);
        await expectVisible(page.getByRole('heading', {name: `Payroll #${context.fixtures.payroll_id}`}), 'the payroll run');
      },
    },
    {
      title: 'Review the preview register',
      narration: 'The preview shows employee gross pay, deductions, and net pay. Check the totals and resolve any warnings before processing.',
      async run(page) {
        await expectVisible(page.getByRole('row', {name: /Ana Reyes/}), 'the Ana Reyes payroll row');
        await expectBodyToContain(page, 'Payroll register', 'the payroll register');
        await page.locator('main').scrollIntoViewIfNeeded();
        await page.waitForTimeout(800);
      },
    },
    {
      title: 'Process and review payroll',
      narration: 'Process the payroll, review the calculated register, and record a review note before approval.',
      async run(page) {
        page.once('dialog', (dialog) => dialog.accept());
        await page.getByRole('button', {name: 'Process payroll'}).click();
        await expectVisible(page.getByRole('button', {name: 'Mark reviewed'}), 'the payroll review action');
        await page.getByPlaceholder('Review note (optional)').fill('Tutorial payroll review');
        await page.getByRole('button', {name: 'Mark reviewed'}).click();
        await expectVisible(page.getByText('Payroll marked as reviewed.'), 'the payroll review confirmation');
      },
    },
    {
      title: 'Approve and download a payslip',
      narration: 'Approve and lock the reviewed run, open Ana Reyes’s payslip, and download the protected PDF.',
      async run(page) {
        const reason = page.getByPlaceholder(/Approval override reason/);
        if (await reason.count() > 0 && await reason.isVisible()) {
          await reason.fill('Single-admin synthetic tutorial payroll');
        }
        page.once('dialog', (dialog) => dialog.accept());
        await page.getByRole('button', {name: 'Approve & lock'}).click();
        await expectVisible(page.getByText('Payroll approved and locked.'), 'the payroll approval confirmation');

        const employeeRow = page.getByRole('row', {name: /Ana Reyes/});
        await employeeRow.getByRole('link', {name: 'View'}).click();
        await expectVisible(page.getByRole('heading', {name: 'Payslip', exact: true}), 'the employee payslip');
        const filename = await downloadFrom(page, page.getByRole('link', {name: 'Download PDF'}), 'The payslip PDF');
        await expectBodyToContain(page, 'Ana Reyes', 'the payslip employee name');
        if (!filename.toLowerCase().endsWith('.pdf')) {
          throw new Error(`Expected a PDF download, received ${filename}.`);
        }
      },
    },
  ],
};
