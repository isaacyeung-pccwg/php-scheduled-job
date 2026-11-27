TRUNCATE TABLE tblTempPRRequesterReportData;
insert into tblTempPRRequesterReportData (ID, Action, Description, Amount, Description1)
select h.ID, 'PRType', 'I', count(d.ID), d.OrderType from tblPCReqHeader h
inner join tblPCReqDetail d on d.ReqID = h.ID
group by h.ID
having count(if(d.OrderType in ('NEW_GOODS','NEW_SERVIC','REPLACE','UPGRADE','DOWNGRADE','RELOCATE'), d.ID, null)) > count(if(d.OrderType in ('RENEW','ASSIGNMENT','CONTINUE'), d.ID, null));

insert into tblTempPRRequesterReportData (ID, Action, Description, Amount, Description1)
select h.ID, 'PRType', 'D', count(d.ID), d.OrderType from tblPCReqHeader h
inner join tblPCReqDetail d on d.ReqID = h.ID
group by h.ID
having count(if(d.OrderType in ('NEW_GOODS','NEW_SERVIC','REPLACE','UPGRADE','DOWNGRADE','RELOCATE'), d.ID, null)) <= count(if(d.OrderType in ('RENEW','ASSIGNMENT','CONTINUE'), d.ID, null));

insert into tblTempPRRequesterReportData (ID, Action, Description, Amount, Description1)
select b.ID, 'BRType', 'I', count(l.ID), l.OrderType from tblBRBudget b
inner join tblBRBudgetLine l on l.BRID = b.ID
group by b.ID
having count(if(l.OrderType in ('NEW_GOODS','NEW_SERVIC','REPLACE','UPGRADE','DOWNGRADE','RELOCATE'), l.ID, null)) > count(if(l.OrderType in ('RENEW','ASSIGNMENT','CONTINUE'), l.ID, null));

insert into tblTempPRRequesterReportData (ID, Action, Description, Amount, Description1)
select b.ID, 'BRType', 'D', count(l.ID), l.OrderType from tblBRBudget b
inner join tblBRBudgetLine l on l.BRID = b.ID
group by b.ID
having count(if(l.OrderType in ('NEW_GOODS','NEW_SERVIC','REPLACE','UPGRADE','DOWNGRADE','RELOCATE'), l.ID, null)) <= count(if(l.OrderType in ('RENEW','ASSIGNMENT','CONTINUE'), l.ID, null));

insert into tblTempPRRequesterReportData (ID, Action, Description)
select t.ID, 'CTType', 'I' from tblPCTermReq t
inner join tblPCCostItem c on c.id = t.prevcostitemid
inner join tblPCReqDetail d on d.id = c.ReqDetailID
where d.OrderType in ('NEW_GOODS','NEW_SERVIC','REPLACE','UPGRADE','DOWNGRADE','RELOCATE');

insert into tblTempPRRequesterReportData (ID, Action, Description)
select t.ID, 'CTType', 'D' from tblPCTermReq t
inner join tblPCCostItem c on c.id = t.prevcostitemid
inner join tblPCReqDetail d on d.id = c.ReqDetailID
where d.OrderType in ('RENEW','ASSIGNMENT','CONTINUE');

insert into tblTempPRRequesterReportData (ID, Action, Description)
select c.ID, 'CIType', 'I' from tblPCCostItem c
inner join tblPCReqDetail d on d.id = c.ReqDetailID
where d.OrderType in ('NEW_GOODS','NEW_SERVIC','REPLACE','UPGRADE','DOWNGRADE','RELOCATE');

insert into tblTempPRRequesterReportData (ID, Action, Description)
select c.ID, 'CIType', 'D' from tblPCCostItem c
inner join tblPCReqDetail d on d.id = c.ReqDetailID
where d.OrderType in ('RENEW','ASSIGNMENT','CONTINUE');

insert into tblTempPRRequesterReportData (Amount, Action, Description, LogDate)
select l.ReferenceID, 
CASE 
WHEN (l.LevelInd = 'ReqHeader' and ((l.Action = 'Submit' AND l.Description = 'Submitted') OR l.Action = 'ReSubmit')) THEN 'PRSubmit'
WHEN (l.LevelInd = 'TermHeader' and ((l.Action = 'Submit' AND  l.Description = 'Submit') OR l.Action = 'ReSubmit')) THEN 'CTSubmit'
END AS 'Action',
l.LogUser,
l.LogDate 
from tblPCEventLog l
inner join tblStaffGps pcc on pcc.LoginName = l.LogUser and pcc.GroupID = 'PCC'
inner join tblGenericCode g on g.CodeType = 'ReqGrpName' and pcc.Region = g.CodeCat and g.ActiveFlag = 1
WHERE (l.LevelInd = 'ReqHeader' and ((l.Action = 'Submit' AND l.Description = 'Submitted') OR l.Action = 'ReSubmit')) or 
(l.LevelInd = 'TermHeader' and ((l.Action = 'Submit' AND  l.Description = 'Submit') OR l.Action = 'ReSubmit'))
group by 
(CASE 
WHEN (l.LevelInd = 'ReqHeader' and ((l.Action = 'Submit' AND l.Description = 'Submitted') OR l.Action = 'ReSubmit')) THEN 'PRSubmit'
WHEN (l.LevelInd = 'TermHeader' and ((l.Action = 'Submit' AND  l.Description = 'Submit') OR l.Action = 'ReSubmit')) THEN 'CTSubmit'
END), l.ID;

insert into tblTempPRRequesterReportData (Amount, Action, Description, LogDate)
select r.CostItemID, 'CIReceived', r.CreateUser, r.CreateDate from tblPCReceipts r
inner join tblStaffGps pcc on pcc.LoginName = r.CreateUser and pcc.GroupID = 'PCC'
inner join tblGenericCode g on g.CodeType = 'ReqGrpName' and pcc.Region = g.CodeCat and g.ActiveFlag = 1 and pcc.Region = g.CodeCat
group by r.CostItemID, r.CreateUser, date(r.CreateDate);

insert into tblTempPRRequesterReportData (ID, Action, Description, LogDate)
select h.ID, 'PRCreated', h.CreateUser, h.CreateDate from tblPCReqHeader h
inner join tblStaffGps pcc on pcc.LoginName = h.CreateUser and pcc.GroupID = 'PCC'
inner join tblGenericCode g on g.CodeType = 'ReqGrpName' and pcc.Region = g.CodeCat and g.ActiveFlag = 1;

insert into tblTempPRRequesterReportData (ID, Action, Description, LogDate)
select b.ID, 'BRCreated', b.CreateUser, b.CreateDate from tblBRBudget b
inner join tblStaffGps pcc on pcc.LoginName = b.CreateUser and pcc.GroupID = 'PCC'
inner join tblGenericCode g on g.CodeType = 'ReqGrpName' and pcc.Region = g.CodeCat and g.ActiveFlag = 1;

insert into tblTempPRRequesterReportData (ID, Action, Description)
select c.ID, 'CIAwtReceipt', c.RequestUser
from tblPCCostItem c 
inner join tblStaffGps pcc on pcc.LoginName = c.RequestUser and pcc.GroupID = 'PCC'
inner join tblGenericCode g on g.CodeType = 'ReqGrpName' and pcc.Region = g.CodeCat and g.ActiveFlag = 1
where c.ItemStatus = 'Ordered';

insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
select 'PRSubmitI', u.Description, u.LogDate, count(p.ID) from tblTempPRRequesterReportData p
inner join tblTempPRRequesterReportData u on u.Action = 'PRSubmit' and u.Amount = p.ID
where p.Action = 'PRType' and p.Description = 'I'
group by u.Description, u.LogDate;

insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
select 'PRSubmitD', u.Description, u.LogDate, count(p.ID) from tblTempPRRequesterReportData p
inner join tblTempPRRequesterReportData u on u.Action = 'PRSubmit' and u.Amount = p.ID
where p.Action = 'PRType' and p.Description = 'D'
group by u.Description, u.LogDate;

insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
select 'PRLSubmitI', u.Description, u.LogDate, sum(p.Amount) from tblTempPRRequesterReportData p
inner join tblTempPRRequesterReportData u on u.Action = 'PRSubmit' and u.Amount = p.ID
where p.Action = 'PRType' and p.Description = 'I'
group by u.Description, u.LogDate;

insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
select 'PRLSubmitD', u.Description, u.LogDate, sum(p.Amount) from tblTempPRRequesterReportData p
inner join tblTempPRRequesterReportData u on u.Action = 'PRSubmit' and u.Amount = p.ID
where p.Action = 'PRType' and p.Description = 'D'
group by u.Description, u.LogDate;

insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
select 'CIReceivedI', u.Description, u.LogDate, count(distinct(c.ID)) from tblTempPRRequesterReportData c
inner join tblTempPRRequesterReportData u on u.Action = 'CIReceived' and u.Amount = c.ID
where c.Action = 'CIType' and c.Description = 'I'
group by u.Description, u.LogDate;

insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
select 'CIReceivedD', u.Description, u.LogDate, count(distinct(c.ID)) from tblTempPRRequesterReportData c
inner join tblTempPRRequesterReportData u on u.Action = 'CIReceived' and u.Amount = c.ID
where c.Action = 'CIType' and c.Description = 'D'
group by u.Description, u.LogDate;

insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
select 'CTSubmitI', u.Description, u.LogDate, count(t.ID) from tblTempPRRequesterReportData t
inner join tblTempPRRequesterReportData u on u.Action = 'CTSubmit' and u.Amount = t.ID
where t.Action = 'CTType' and t.Description = 'I'
group by u.Description, u.LogDate;

insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
select 'CTSubmitD', u.Description, u.LogDate, count(t.ID) from tblTempPRRequesterReportData t
inner join tblTempPRRequesterReportData u on u.Action = 'CTSubmit' and u.Amount = t.ID
where t.Action = 'CTType' and t.Description = 'D'
group by u.Description, u.LogDate;

insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
select 'BRCreatedI', u.Description, u.LogDate, count(b.ID) from tblTempPRRequesterReportData b
inner join tblTempPRRequesterReportData u on u.Action = 'BRCreated' and u.ID = b.ID
where b.Action = 'BRType' and b.Description = 'I'
group by u.Description, u.LogDate;

insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
select 'BRCreatedD', u.Description, u.LogDate, count(b.ID) from tblTempPRRequesterReportData b
inner join tblTempPRRequesterReportData u on u.Action = 'BRCreated' and u.ID = b.ID
where b.Action = 'BRType' and b.Description = 'D'
group by u.Description, u.LogDate;

insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
select 'PRCreatedI', u.Description, u.LogDate, count(p.ID) from tblTempPRRequesterReportData p
inner join tblTempPRRequesterReportData u on u.Action = 'PRCreated' and u.ID = p.ID
where p.Action = 'PRType' and p.Description = 'I'
group by u.Description, u.LogDate;

insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
select 'PRCreatedD', u.Description, u.LogDate, count(p.ID) from tblTempPRRequesterReportData p
inner join tblTempPRRequesterReportData u on u.Action = 'PRCreated' and u.ID = p.ID
where p.Action = 'PRType' and p.Description = 'D'
group by u.Description, u.LogDate;

truncate table tblTempPRRequesterReport;
insert into tblTempPRRequesterReport (LogDate, LoginName)
select d.LogDate, d.Description from tblTempPRRequesterReportData d
where d.Action in ('PRSubmit', 'CTSubmit', 'PRCreated', 'BRCreated')
group by d.Description, d.LogDate;

update tblTempPRRequesterReport d 
inner join tblTempPRRequesterReportData PRSubmitI on PRSubmitI.Action = 'PRSubmitI' and PRSubmitI.Description = d.LoginName and PRSubmitI.LogDate = d.LogDate
set d.PRSubmitI = PRSubmitI.Amount;

update tblTempPRRequesterReport d 
inner join tblTempPRRequesterReportData PRSubmitD on PRSubmitD.Action = 'PRSubmitD' and PRSubmitD.Description = d.LoginName and PRSubmitD.LogDate = d.LogDate
set d.PRSubmitD = PRSubmitD.Amount;

update tblTempPRRequesterReport d 
inner join tblTempPRRequesterReportData PRLSubmitI on PRLSubmitI.Action = 'PRLSubmitI' and PRLSubmitI.Description = d.LoginName and PRLSubmitI.LogDate = d.LogDate
set d.PRLSubmitI = PRLSubmitI.Amount;

update tblTempPRRequesterReport d 
inner join tblTempPRRequesterReportData PRLSubmitD on PRLSubmitD.Action = 'PRLSubmitD' and PRLSubmitD.Description = d.LoginName and PRLSubmitD.LogDate = d.LogDate
set d.PRLSubmitD = PRLSubmitD.Amount;

update tblTempPRRequesterReport d 
inner join tblTempPRRequesterReportData CTSubmitI on CTSubmitI.Action = 'CTSubmitI' and CTSubmitI.Description = d.LoginName and CTSubmitI.LogDate = d.LogDate
set d.CTSubmitI = CTSubmitI.Amount;

update tblTempPRRequesterReport d 
inner join tblTempPRRequesterReportData CTSubmitD on CTSubmitD.Action = 'CTSubmitD' and CTSubmitD.Description = d.LoginName and CTSubmitD.LogDate = d.LogDate
set d.CTSubmitD = CTSubmitD.Amount;

update tblTempPRRequesterReport d 
inner join tblTempPRRequesterReportData BRCreatedI on BRCreatedI.Action = 'BRCreatedI' and BRCreatedI.Description = d.LoginName and BRCreatedI.LogDate = d.LogDate
set d.BRCreatedI = BRCreatedI.Amount;

update tblTempPRRequesterReport d 
inner join tblTempPRRequesterReportData BRCreatedD on BRCreatedD.Action = 'BRCreatedD' and BRCreatedD.Description = d.LoginName and BRCreatedD.LogDate = d.LogDate
set d.BRCreatedD = BRCreatedD.Amount;

update tblTempPRRequesterReport d 
inner join tblTempPRRequesterReportData PRCreatedI on PRCreatedI.Action = 'PRCreatedI' and PRCreatedI.Description = d.LoginName and PRCreatedI.LogDate = d.LogDate
set d.PRCreatedI = PRCreatedI.Amount;

update tblTempPRRequesterReport d 
inner join tblTempPRRequesterReportData PRCreatedD on PRCreatedD.Action = 'PRCreatedD' and PRCreatedD.Description = d.LoginName and PRCreatedD.LogDate = d.LogDate
set d.PRCreatedD = PRCreatedD.Amount;

update tblTempPRRequesterReportData u
inner join tblTempPRRequesterReportData c on c.ID = u.Amount and c.Action = 'CIType'
set u.Description1 = c.Description
where u.Action = 'CIReceived';

update tblTempPRRequesterReportData u
inner join tblTempPRRequesterReportData c on c.ID = u.ID and c.Action = 'CIType'
set u.Description1 = c.Description
where u.Action = 'CIAwtReceipt';

