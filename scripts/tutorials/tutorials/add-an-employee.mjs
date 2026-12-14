import {expectBodyToContain, expectVisible, loginAdmin} from '../lib/common.mjs';

export default {
  meta: {
    slug: 'add-an-employee',
    title: 'Add an employee',
  },
  async prepare(page, context) {
    await loginAdmin(page, context);
    await page.goto(`${context.baseUrl}/app/resources/department/new`);
    await page.locator('#form-code').fill('E2E-TUT-HR');
    await page.locator('#form-name').fill('Tutorial HR');
    await page.getByRole('button', {name: 'Create'}).click();
    await expectVisible(page.getByText('Record created.'), 'the department creation confirmation');

    await page.goto(`${context.baseUrl}/app/resources/employment-type/new`);
    await page.locator('#form-code').fill('E2E-TUT');
    await page.locator('#form-name').fill('E2E Tutorial Regular');
    await page.getByRole('button', {name: 'Create'}).click();
    await expectVisible(page.getByText('Record created.'), 'the employment type creation confirmation');
  },
  async start(page, context) {
    await loginAdmin(page, context);
    await page.goto(`${context.baseUrl}/app/resources/employee`);
    await expectVisible(page.getByRole('link', {name: 'Create Employee'}), 'the employee list');
  },
  chapters: [
    {
      title: 'Open the employee form',
      narration: 'From the employee list, choose Create Employee to open the record form.',
      async run(page) {
        await page.getByRole('link', {name: 'Create Employee'}).click();
        await expectVisible(page.locator('#form-employee-number'), 'the employee number field');
        await page.waitForTimeout(500);
      },
    },
    {
      title: 'Enter identity and assignment',
      narration: 'Enter a unique employee number and name, then assign an office, department, employment type, and position.',
      async run(page) {
        await page.locator('#form-employee-number').fill('E2E-VID01');
        await page.locator('#form-last-name').fill('Tutorial');
        await page.locator('#form-first-name').fill('Alex');
        await page.locator('#form-office').selectOption({label: 'E2E Head Office'});
        await page.locator('#form-department').selectOption({label: 'Tutorial HR'});
        await page.locator('#form-employmenttype').selectOption({label: 'E2E Tutorial Regular'});
        await page.locator('#form-position').fill('HR Assistant');
        await expectBodyToContain(page, 'Tutorial HR', 'the selected department');
      },
    },
    {
      title: 'Set payroll details',
      narration: 'Choose the monthly payment type, enter the basic salary, and select the company payroll group.',
      async run(page) {
        const paymentType = page.locator('#form-payment-type');
        if (await paymentType.count() > 0) {
          await paymentType.selectOption('monthly');
        }
        await page.locator('#form-basic-salary').fill('45000');
        await page.locator('#form-payroll-group').selectOption({label: 'E2E Semi-monthly'});
        await page.waitForTimeout(600);
      },
    },
    {
      title: 'Save and reopen the record',
      narration: 'Save the employee, confirm the record was created, then return to the list and reopen the new employee.',
      async run(page, context) {
        await page.getByRole('button', {name: 'Create', exact: true}).click();
        await expectVisible(page.getByText('Record created.'), 'the employee creation confirmation');
        await expectVisible(page.getByRole('heading', {name: /Tutorial, Alex/}), 'the new employee record');
        const employeeUrl = page.url();

        await page.goto(`${context.baseUrl}/app/resources/employee`);
        await expectBodyToContain(page, 'E2E-VID01', 'the saved employee in the list');
        await page.goto(employeeUrl);
        await expectVisible(page.getByRole('heading', {name: /Tutorial, Alex/}), 'the reopened employee record');
      },
    },
  ],
};
