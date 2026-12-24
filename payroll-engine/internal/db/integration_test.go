package db

import (
	"context"
	"database/sql"
	"os"
	"strings"
	"sync"
	"testing"
	"time"

	"github.com/go-sql-driver/mysql"
	"github.com/kawayanmedia/openhrph-payroll-engine/internal/model"
	"github.com/kawayanmedia/openhrph-payroll-engine/internal/money"
)

// These tests use an isolated MySQL schema created by the CI service. They
// deliberately avoid SQLite: the loader uses MySQL-specific SQL and the writer
// relies on InnoDB transaction semantics.
func integrationDB(t *testing.T) *sql.DB {
	t.Helper()

	dsn := os.Getenv("PAYROLL_ENGINE_TEST_DSN")
	if dsn == "" {
		t.Skip("PAYROLL_ENGINE_TEST_DSN is not set; skipping MySQL integration test")
	}

	config, err := mysql.ParseDSN(dsn)
	if err != nil {
		t.Fatalf("parse MySQL test DSN: %v", err)
	}
	if !strings.HasSuffix(config.DBName, "_test") {
		t.Fatalf("refusing to run destructive integration fixtures against database %q; use a dedicated *_test schema", config.DBName)
	}

	database, err := sql.Open("mysql", dsn)
	if err != nil {
		t.Fatalf("open MySQL test database: %v", err)
	}
	database.SetMaxOpenConns(4)
	database.SetMaxIdleConns(1)

	if err := database.Ping(); err != nil {
		database.Close()
		t.Fatalf("ping MySQL test database: %v", err)
	}

	t.Cleanup(func() { _ = database.Close() })

	return database
}

func resetIntegrationTables(t *testing.T, database *sql.DB) {
	t.Helper()

	_, _ = database.Exec("DROP TRIGGER IF EXISTS fail_payroll_audit_insert")
	for _, table := range []string{
		"payroll_detail_deductions", "payroll_detail_revisions",
		"payroll_audit_events", "employee_payroll_ytd_de_minimis",
		"employee_payroll_ytd", "payroll_details", "timesheets",
		"offices", "employees", "payroll_groups", "payrolls",
		"settings", "installation_settings", "companies",
	} {
		if _, err := database.Exec("DROP TABLE IF EXISTS " + table); err != nil {
			t.Fatalf("drop fixture table %s: %v", table, err)
		}
	}
}

func TestLoadReadsSeededMySQLPayrollFixture(t *testing.T) {
	database := integrationDB(t)
	resetIntegrationTables(t, database)
	t.Cleanup(func() { resetIntegrationTables(t, database) })

	statements := []string{
		`CREATE TABLE payrolls (
			id BIGINT PRIMARY KEY, company_id BIGINT NOT NULL, payroll_group_id BIGINT NOT NULL,
			status VARCHAR(30), cut_off VARCHAR(30), date_from DATE, date_to DATE, payroll_date DATE,
			type VARCHAR(30), meta JSON, country_code VARCHAR(2), rules_snapshot JSON, deleted_at DATETIME NULL
		) ENGINE=InnoDB`,
		`CREATE TABLE payroll_groups (
			id BIGINT PRIMARY KEY, company_id BIGINT NOT NULL, frequency VARCHAR(30), days_year INT,
			hours_day INT, sss_schedule VARCHAR(30), phil_health_schedule VARCHAR(30),
			hdmf_schedule VARCHAR(30), tax_schedule VARCHAR(30), compute_undertime TINYINT,
			deleted_at DATETIME NULL
		) ENGINE=InnoDB`,
		`CREATE TABLE offices (id BIGINT PRIMARY KEY, region VARCHAR(100), industry VARCHAR(100)) ENGINE=InnoDB`,
		`CREATE TABLE employees (
			id BIGINT PRIMARY KEY, company_id BIGINT NOT NULL, payroll_group_id BIGINT NOT NULL,
			office_id BIGINT NULL, employee_number VARCHAR(50), first_name VARCHAR(100), last_name VARCHAR(100),
			basic_salary BIGINT, daily_rate BIGINT, tax_status VARCHAR(20), dependents VARCHAR(10),
			payment_type VARCHAR(30), is_monday_friday TINYINT, is_minimum_wage TINYINT,
			rest_day_pay TINYINT, regular_holiday_pay TINYINT, special_holiday_pay TINYINT,
			premium_holiday_pay TINYINT, regular_holiday_special_holiday_pay TINYINT,
			overtime_pay TINYINT, night_differential TINYINT, deminimis TINYINT,
			date_hired DATE NULL, date_resigned DATE NULL, total_vacation_leave DECIMAL(8,2),
			total_sick_leave DECIMAL(8,2), region VARCHAR(100), industry VARCHAR(100), deleted_at DATETIME NULL
		) ENGINE=InnoDB`,
		`CREATE TABLE timesheets (
			id BIGINT AUTO_INCREMENT PRIMARY KEY, employee_id BIGINT NOT NULL, log_date DATE NOT NULL,
			day_type VARCHAR(30), day_rate_code VARCHAR(30), is_absent TINYINT, is_leave TINYINT,
			is_paid_leave TINYINT, leave_half_day TINYINT, actual_regular DECIMAL(10,2),
			actual_ot DECIMAL(10,2), actual_nt DECIMAL(10,2), actual_nt_ot DECIMAL(10,2),
			ut DECIMAL(10,2), regular DECIMAL(10,2), ot DECIMAL(10,2), nt DECIMAL(10,2),
			logs LONGTEXT, am_login VARCHAR(20), am_logout VARCHAR(20), pm_login VARCHAR(20),
			pm_logout VARCHAR(20), am_out_morning VARCHAR(20), deleted_at DATETIME NULL
		) ENGINE=InnoDB`,
	}
	for _, statement := range statements {
		if _, err := database.Exec(statement); err != nil {
			t.Fatalf("create loader fixture schema: %v", err)
		}
	}

	_, err := database.Exec(`INSERT INTO payrolls
		(id, company_id, payroll_group_id, status, cut_off, date_from, date_to, payroll_date, type, meta, country_code)
		VALUES (7001, 101, 501, 'open', 'first_pay', '2026-12-01', '2026-12-15', '2026-12-15', 'regular', '{}', 'PH')`)
	if err != nil {
		t.Fatalf("seed payroll: %v", err)
	}
	_, err = database.Exec(`INSERT INTO payroll_groups
		(id, company_id, frequency, days_year, hours_day, compute_undertime)
		VALUES (501, 101, 'semi-monthly', 261, 8, 0)`)
	if err != nil {
		t.Fatalf("seed payroll group: %v", err)
	}
	_, err = database.Exec(`INSERT INTO employees
		(id, company_id, payroll_group_id, employee_number, first_name, last_name, basic_salary, daily_rate,
		 tax_status, dependents, payment_type, is_monday_friday, is_minimum_wage, date_hired,
		 total_vacation_leave, total_sick_leave, region, industry)
		VALUES (9001, 101, 501, 'SYN-001', 'Synthetic', 'Employee', 5000000, 250000,
		        'S', '0', 'monthly', 1, 0, '2024-01-01', 5, 5, 'NCR', 'NON-AGRICULTURE')`)
	if err != nil {
		t.Fatalf("seed employee: %v", err)
	}

	input, err := Load(context.Background(), database, 7001)
	if err != nil {
		t.Fatalf("Load() returned error: %v", err)
	}
	if input.Run.CompanyID != 101 || input.Run.GroupID != 501 {
		t.Fatalf("loaded tenant/group = %d/%d, want 101/501", input.Run.CompanyID, input.Run.GroupID)
	}
	if len(input.Employees) != 1 {
		t.Fatalf("loaded %d employees, want exactly one", len(input.Employees))
	}
	employee := input.Employees[0]
	if employee.ID != 9001 || employee.Number != "SYN-001" || employee.Name != "Synthetic Employee" {
		t.Fatalf("unexpected employee fixture mapping: %#v", employee)
	}
	if int64(employee.MonthlyBasic) != 5000000 {
		t.Fatalf("monthly salary = %d centavos, want 5000000", employee.MonthlyBasic)
	}
}

func TestWriteRollsBackDetailsRevisionYTDAndPayrollWhenAuditFails(t *testing.T) {
	database := integrationDB(t)
	resetIntegrationTables(t, database)
	t.Cleanup(func() { resetIntegrationTables(t, database) })

	detailColumns := `company_id BIGINT, payroll_id BIGINT, employee_id BIGINT, year INT,
		basic_monthly_salary BIGINT, basic_salary BIGINT, daily_rate BIGINT,
		gross_income BIGINT, taxable_income BIGINT, non_taxable_income BIGINT, withholding_tax BIGINT,
		sss_employee BIGINT, sss_provident_employee BIGINT, sss_employee_total BIGINT,
		sss_employer BIGINT, sss_provident_employer BIGINT, sss_employer_ec_er BIGINT, sss_employer_total BIGINT, sss_total BIGINT,
		hdmf_employee BIGINT, hdmf_employer BIGINT, hdmf_total BIGINT,
		philhealth_employee BIGINT, philhealth_employer BIGINT, total_philhealth BIGINT,
		gsis_employee BIGINT, gsis_employer BIGINT, gsis_total BIGINT,
		regular_hours DECIMAL(10,2), regular_pay BIGINT, overtime_hours DECIMAL(10,2), overtime_pay BIGINT,
		night_hours DECIMAL(10,2), night_pay BIGINT, rest_day_pay BIGINT, holiday_pay BIGINT,
		absent_days DECIMAL(10,2), absent_days_amount BIGINT, undertime_hours DECIMAL(10,2), undertime_pay BIGINT,
		allowance BIGINT, incentive BIGINT, compensations LONGTEXT, bonus BIGINT, commission BIGINT,
		thirteenth_month BIGINT, leave_conversion BIGINT, separation_pay BIGINT, loans BIGINT,
		basic_earned BIGINT, benefit_exempt BIGINT, de_minimis_exempt LONGTEXT, minimum_wage_exemption BIGINT,
		warnings LONGTEXT, total_employee BIGINT, total_employer BIGINT, total_deductions BIGINT, net_pay BIGINT,
		created_at DATETIME, updated_at DATETIME, deleted_at DATETIME NULL`
	if _, err := database.Exec("CREATE TABLE payroll_details (id BIGINT AUTO_INCREMENT PRIMARY KEY, " + detailColumns + ") ENGINE=InnoDB"); err != nil {
		t.Fatalf("create payroll_details: %v", err)
	}
	revisionColumns := `company_id BIGINT, payroll_id BIGINT, revision INT, payroll_status VARCHAR(30),
		engine_version VARCHAR(50), employee_id BIGINT, basic_monthly_salary BIGINT, basic_salary BIGINT,
		daily_rate BIGINT, gross_income BIGINT, taxable_income BIGINT, non_taxable_income BIGINT,
		withholding_tax BIGINT, sss_employee BIGINT, sss_provident_employee BIGINT, sss_employer BIGINT,
		sss_provident_employer BIGINT, sss_employer_ec_er BIGINT, hdmf_employee BIGINT, hdmf_employer BIGINT,
		philhealth_employee BIGINT, philhealth_employer BIGINT, gsis_employee BIGINT, gsis_employer BIGINT,
		gsis_total BIGINT, regular_pay BIGINT, overtime_pay BIGINT, night_pay BIGINT, rest_day_pay BIGINT,
		holiday_pay BIGINT, allowance BIGINT, incentive BIGINT, total_employee BIGINT, total_employer BIGINT,
		total_deductions BIGINT, net_pay BIGINT, warnings LONGTEXT, created_at DATETIME`
	if _, err := database.Exec("CREATE TABLE payroll_detail_revisions (id BIGINT AUTO_INCREMENT PRIMARY KEY, " + revisionColumns + ") ENGINE=InnoDB"); err != nil {
		t.Fatalf("create payroll_detail_revisions: %v", err)
	}
	for _, statement := range []string{
		`CREATE TABLE payrolls (
			id BIGINT PRIMARY KEY, company_id BIGINT, status VARCHAR(30), gross_amount BIGINT, net_amount BIGINT,
			updated_at DATETIME, engine_version VARCHAR(50), processed_at DATETIME, processed_employees INT,
			warnings LONGTEXT, input_hash VARCHAR(100)
		) ENGINE=InnoDB`,
		`CREATE TABLE employee_payroll_ytd (
			company_id BIGINT, employee_id BIGINT, year INT, basic_earned BIGINT, gross_earned BIGINT,
			taxable_income BIGINT, tax_withheld BIGINT, contributions BIGINT, thirteenth_month_paid BIGINT,
			other_benefits BIGINT, created_at DATETIME, updated_at DATETIME,
			PRIMARY KEY (company_id, employee_id, year)
		) ENGINE=InnoDB`,
		`CREATE TABLE payroll_audit_events (
			id BIGINT AUTO_INCREMENT PRIMARY KEY, company_id BIGINT, payroll_id BIGINT, event VARCHAR(40),
			actor_id BIGINT NULL, reason TEXT NULL, engine_version VARCHAR(50), gross_amount BIGINT,
			net_amount BIGINT, payload LONGTEXT, created_at DATETIME
		) ENGINE=InnoDB`,
	} {
		if _, err := database.Exec(statement); err != nil {
			t.Fatalf("create writer fixture schema: %v", err)
		}
	}

	if _, err := database.Exec(`INSERT INTO payrolls (id, company_id, status, gross_amount, net_amount)
		VALUES (7002, 101, 'running', 500000, 400000)`); err != nil {
		t.Fatalf("seed payroll: %v", err)
	}
	if _, err := database.Exec(`INSERT INTO payroll_details
		(company_id, payroll_id, employee_id, year, gross_income, taxable_income, basic_earned,
		 benefit_exempt, withholding_tax, sss_employee_total, hdmf_employee, philhealth_employee,
		 gsis_employee, total_deductions, net_pay, warnings, created_at, updated_at)
		VALUES (101, 7002, 9001, 2026, 500000, 450000, 400000, 10000, 50000,
		        10000, 2000, 3000, 0, 65000, 435000, '[]', NOW(), NOW())`); err != nil {
		t.Fatalf("seed existing payroll detail: %v", err)
	}
	if _, err := database.Exec(`INSERT INTO employee_payroll_ytd
		(company_id, employee_id, year, basic_earned, gross_earned, taxable_income, tax_withheld,
		 contributions, thirteenth_month_paid, other_benefits, created_at, updated_at)
		VALUES (101, 9001, 2026, 400000, 500000, 450000, 50000, 15000, 0, 10000, NOW(), NOW())`); err != nil {
		t.Fatalf("seed YTD ledger: %v", err)
	}
	if _, err := database.Exec(`CREATE TRIGGER fail_payroll_audit_insert BEFORE INSERT ON payroll_audit_events
		FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'injected audit failure'`); err != nil {
		t.Fatalf("create failure trigger: %v", err)
	}

	run := Run{
		PayrollID: 7002, CompanyID: 101, GroupID: 501, Status: "running",
		Type: model.RunRegular, PayrollDate: time.Date(2026, 12, 15, 0, 0, 0, 0, time.UTC),
	}
	slip := model.Payslip{
		EmployeeID: 9001, Gross: money.Centavos(900000), TaxableIncome: money.Centavos(850000),
		BasicEarned: money.Centavos(700000), WithholdingTax: money.Centavos(50000),
		TotalDeductions: money.Centavos(100000), NetPay: money.Centavos(800000),
	}
	_, err := Write(context.Background(), database, run, []model.Payslip{slip}, WriteOptions{
		EngineVersion: "integration-test", InputHash: "synthetic-fixture-hash",
	})
	if err == nil {
		t.Fatal("Write() succeeded; expected the injected audit insert failure")
	}

	var detailCount, revisionCount, auditCount int
	var gross, net, ytdGross int64
	var status string
	if err := database.QueryRow("SELECT COUNT(*) FROM payroll_details WHERE payroll_id = 7002").Scan(&detailCount); err != nil {
		t.Fatal(err)
	}
	if err := database.QueryRow("SELECT COUNT(*) FROM payroll_detail_revisions WHERE payroll_id = 7002").Scan(&revisionCount); err != nil {
		t.Fatal(err)
	}
	if err := database.QueryRow("SELECT COUNT(*) FROM payroll_audit_events WHERE payroll_id = 7002").Scan(&auditCount); err != nil {
		t.Fatal(err)
	}
	if err := database.QueryRow("SELECT gross_amount, net_amount, status FROM payrolls WHERE id = 7002").Scan(&gross, &net, &status); err != nil {
		t.Fatal(err)
	}
	if err := database.QueryRow("SELECT gross_earned FROM employee_payroll_ytd WHERE company_id = 101 AND employee_id = 9001 AND year = 2026").Scan(&ytdGross); err != nil {
		t.Fatal(err)
	}

	if detailCount != 1 || revisionCount != 0 || auditCount != 0 {
		t.Fatalf("partial writes after rollback: details=%d revisions=%d audit=%d", detailCount, revisionCount, auditCount)
	}
	if gross != 500000 || net != 400000 || status != "processed" {
		t.Fatalf("payroll changed despite rollback: gross=%d net=%d status=%q", gross, net, status)
	}
	if ytdGross != 500000 {
		t.Fatalf("YTD gross changed despite rollback: got %d, want 500000", ytdGross)
	}

	// Once one writer commits, a duplicate worker must not replace the run or
	// create another revision/audit event.
	if _, err := database.Exec("DROP TRIGGER IF EXISTS fail_payroll_audit_insert"); err != nil {
		t.Fatalf("drop injected failure trigger: %v", err)
	}
	if _, err := Write(context.Background(), database, run, []model.Payslip{slip}, WriteOptions{
		EngineVersion: "integration-test", InputHash: "synthetic-fixture-hash",
	}); err != nil {
		t.Fatalf("first writer should succeed for a running payroll: %v", err)
	}

	if _, err := Write(context.Background(), database, run, []model.Payslip{slip}, WriteOptions{
		EngineVersion: "integration-test", InputHash: "synthetic-fixture-hash",
	}); err == nil {
		t.Fatal("duplicate writer succeeded after the payroll had already been processed")
	}

	if err := database.QueryRow("SELECT COUNT(*) FROM payroll_details WHERE payroll_id = 7002").Scan(&detailCount); err != nil {
		t.Fatal(err)
	}
	if err := database.QueryRow("SELECT COUNT(*) FROM payroll_detail_revisions WHERE payroll_id = 7002").Scan(&revisionCount); err != nil {
		t.Fatal(err)
	}
	if err := database.QueryRow("SELECT COUNT(*) FROM payroll_audit_events WHERE payroll_id = 7002").Scan(&auditCount); err != nil {
		t.Fatal(err)
	}
	if detailCount != 1 || revisionCount != 1 || auditCount != 1 {
		t.Fatalf("duplicate writer changed persisted output: details=%d revisions=%d audit=%d", detailCount, revisionCount, auditCount)
	}
}


func TestConcurrentPayrollClaimsHaveExactlyOneWinner(t *testing.T) {
	database := integrationDB(t)
	resetIntegrationTables(t, database)
	t.Cleanup(func() { resetIntegrationTables(t, database) })

	if _, err := database.Exec(`CREATE TABLE payrolls (
		id BIGINT PRIMARY KEY, company_id BIGINT NOT NULL, status VARCHAR(30) NOT NULL
	) ENGINE=InnoDB`); err != nil {
		t.Fatalf("create payroll claim fixture: %v", err)
	}
	if _, err := database.Exec("INSERT INTO payrolls (id, company_id, status) VALUES (7100, 101, 'queued')"); err != nil {
		t.Fatalf("seed queued payroll: %v", err)
	}

	start := make(chan struct{})
	results := make(chan int64, 2)
	errorsFound := make(chan error, 2)
	var workers sync.WaitGroup

	for range 2 {
		workers.Add(1)
		go func() {
			defer workers.Done()
			<-start

			result, err := database.Exec(`UPDATE payrolls
				SET status = 'running'
				WHERE id = 7100 AND company_id = 101 AND status = 'queued'`)
			if err != nil {
				errorsFound <- err
				return
			}
			affected, err := result.RowsAffected()
			if err != nil {
				errorsFound <- err
				return
			}
			results <- affected
		}()
	}

	close(start)
	workers.Wait()
	close(results)
	close(errorsFound)

	for err := range errorsFound {
		t.Fatalf("concurrent claim failed: %v", err)
	}

	var winners int64
	for affected := range results {
		winners += affected
	}
	if winners != 1 {
		t.Fatalf("concurrent claims affected %d rows; exactly one worker must win", winners)
	}

	var status string
	if err := database.QueryRow("SELECT status FROM payrolls WHERE id = 7100").Scan(&status); err != nil {
		t.Fatal(err)
	}
	if status != "running" {
		t.Fatalf("final payroll status = %q, want running", status)
	}
}
